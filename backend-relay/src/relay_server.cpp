#include "relay_server.hpp"

#include <arpa/inet.h>
#include <algorithm>
#include <cerrno>
#include <cstring>
#include <iostream>
#include <random>
#include <sys/select.h>
#include <sys/socket.h>
#include <unistd.h>
#include <utility>

namespace npshop::relay {
namespace {

std::string FixedString(const char *data, std::size_t max_size) {
    const auto len = strnlen(data, max_size);
    return std::string(data, len);
}

std::string EndpointToString(const sockaddr_in &addr) {
    char ip[INET_ADDRSTRLEN]{};
    inet_ntop(AF_INET, &addr.sin_addr, ip, sizeof(ip));
    return std::string(ip) + ":" + std::to_string(ntohs(addr.sin_port));
}

} // namespace

RelayServer::RelayServer(RelayConfig config) : config_(std::move(config)), rng_(std::random_device{}()) {}

int RelayServer::Run() {
    std::cout.setf(std::ios::unitbuf);

    socket_fd_ = ::socket(AF_INET, SOCK_DGRAM, 0);
    if (socket_fd_ < 0) {
        std::cerr << "socket failed: " << std::strerror(errno) << "\n";
        return 1;
    }

    sockaddr_in bind_addr{};
    bind_addr.sin_family = AF_INET;
    bind_addr.sin_port = htons(config_.port);
    if (inet_pton(AF_INET, config_.bind_host.c_str(), &bind_addr.sin_addr) != 1) {
        std::cerr << "invalid bind host: " << config_.bind_host << "\n";
        return 1;
    }

    if (::bind(socket_fd_, reinterpret_cast<sockaddr *>(&bind_addr), sizeof(bind_addr)) < 0) {
        std::cerr << "bind failed: " << std::strerror(errno) << "\n";
        return 1;
    }

    std::cout << "NPShopOnline relay listening on " << config_.bind_host << ":" << config_.port << "\n";

    std::array<std::uint8_t, protocol::MaxDatagramSize> buffer{};
    while (true) {
        fd_set read_set;
        FD_ZERO(&read_set);
        FD_SET(socket_fd_, &read_set);
        timeval timeout{1, 0};

        const int ready = ::select(socket_fd_ + 1, &read_set, nullptr, nullptr, &timeout);
        if (ready < 0) {
            if (errno == EINTR) {
                continue;
            }
            std::cerr << "select failed: " << std::strerror(errno) << "\n";
            return 1;
        }

        if (ready > 0 && FD_ISSET(socket_fd_, &read_set)) {
            sockaddr_in from{};
            socklen_t from_len = sizeof(from);
            const auto received = ::recvfrom(socket_fd_, buffer.data(), buffer.size(), 0,
                                             reinterpret_cast<sockaddr *>(&from), &from_len);
            if (received > 0) {
                datagrams_rx_++;
                HandleDatagram(buffer.data(), static_cast<std::size_t>(received), from);
            }
        }

        CleanupExpiredPeers();
        PrintMetrics();
    }
}

void RelayServer::HandleDatagram(const std::uint8_t *data, std::size_t size, const sockaddr_in &from) {
    protocol::Header header{};
    if (size < sizeof(header)) {
        return;
    }
    std::memcpy(&header, data, sizeof(header));
    if (!protocol::ValidateHeader(header, size)) {
        return;
    }

    const auto *payload = data + sizeof(protocol::Header);
    const auto payload_size = static_cast<std::size_t>(header.payload_size);
    const auto type = static_cast<protocol::PacketType>(header.type);

    if (type == protocol::PacketType::Hello) {
        HandleHello(header, payload, payload_size, from);
        return;
    }

    Peer *peer = FindPeer(header.session_id);
    if (peer == nullptr) {
        return;
    }
    peer->last_seen = std::chrono::steady_clock::now();
    peer->packets_rx++;

    switch (type) {
    case protocol::PacketType::KeepAlive:
        SendPacket(peer->address, protocol::PacketType::KeepAlive, peer->session_id, peer->peer_id, header.sequence, nullptr, 0);
        break;
    case protocol::PacketType::Ping:
        SendPacket(peer->address, protocol::PacketType::Pong, peer->session_id, peer->peer_id, header.sequence, payload, header.payload_size);
        break;
    case protocol::PacketType::LanUdp:
        HandleLanUdp(header, data, size);
        break;
    case protocol::PacketType::Goodbye:
        RemovePeer(header.session_id);
        break;
    default:
        break;
    }
}

void RelayServer::HandleHello(const protocol::Header &, const std::uint8_t *payload, std::size_t size, const sockaddr_in &from) {
    if (size < sizeof(protocol::HelloPayload)) {
        return;
    }

    protocol::HelloPayload hello{};
    std::memcpy(&hello, payload, sizeof(hello));

    RemoveEndpointDuplicates(from);

    Peer peer{};
    peer.address = from;
    peer.session_id = NextId();
    peer.peer_id = NextId();
    peer.room_id = FixedString(hello.room_id.data(), hello.room_id.size());
    peer.nickname = FixedString(hello.nickname.data(), hello.nickname.size());
    peer.mtu = hello.mtu == 0 || hello.mtu > protocol::MaxLanPayloadSize ? protocol::MaxLanPayloadSize : hello.mtu;
    peer.last_seen = std::chrono::steady_clock::now();

    rooms_[peer.room_id].push_back(peer.session_id);
    peers_.emplace(peer.session_id, peer);

    std::cout << "join room=" << peer.room_id << " nick=" << peer.nickname
              << " peer=" << peer.peer_id << " from=" << EndpointToString(from) << "\n";

    SendPacket(from, protocol::PacketType::HelloAck, peer.session_id, peer.peer_id, 0, nullptr, 0);
}

void RelayServer::HandleLanUdp(const protocol::Header &header, const std::uint8_t *data, std::size_t size) {
    Peer *sender = FindPeer(header.session_id);
    if (sender == nullptr) {
        return;
    }

    auto room_it = rooms_.find(sender->room_id);
    if (room_it == rooms_.end()) {
        return;
    }

    for (const auto session_id : room_it->second) {
        if (session_id == sender->session_id) {
            continue;
        }
        Peer *target = FindPeer(session_id);
        if (target == nullptr) {
            continue;
        }
        const auto sent = ::sendto(socket_fd_, data, size, 0, reinterpret_cast<const sockaddr *>(&target->address), sizeof(target->address));
        if (sent > 0) {
            datagrams_tx_++;
            lan_packets_relayed_++;
        }
        target->packets_tx++;
    }
}

void RelayServer::SendPacket(const sockaddr_in &to, protocol::PacketType type, std::uint64_t session_id,
                             std::uint64_t peer_id, std::uint64_t sequence, const void *payload, std::uint16_t payload_size) {
    std::array<std::uint8_t, protocol::MaxDatagramSize> buffer{};
    const auto header = protocol::MakeHeader(type, session_id, peer_id, sequence, payload_size);
    std::memcpy(buffer.data(), &header, sizeof(header));
    if (payload != nullptr && payload_size > 0) {
        std::memcpy(buffer.data() + sizeof(header), payload, payload_size);
    }
    const auto sent = ::sendto(socket_fd_, buffer.data(), sizeof(header) + payload_size, 0,
                               reinterpret_cast<const sockaddr *>(&to), sizeof(to));
    if (sent > 0) {
        datagrams_tx_++;
    }
}

void RelayServer::CleanupExpiredPeers() {
    const auto now = std::chrono::steady_clock::now();
    for (auto it = peers_.begin(); it != peers_.end();) {
        if (now - it->second.last_seen > config_.peer_timeout) {
            std::cout << "timeout peer=" << it->second.peer_id << " room=" << it->second.room_id << "\n";
            const auto session_id = it->first;
            ++it;
            RemovePeer(session_id);
        } else {
            ++it;
        }
    }

    for (auto it = rooms_.begin(); it != rooms_.end();) {
        auto &sessions = it->second;
        sessions.erase(std::remove_if(sessions.begin(), sessions.end(), [this](std::uint64_t id) {
            return peers_.find(id) == peers_.end();
        }), sessions.end());
        if (sessions.empty()) {
            it = rooms_.erase(it);
        } else {
            ++it;
        }
    }
}

Peer *RelayServer::FindPeer(std::uint64_t session_id) {
    auto it = peers_.find(session_id);
    return it == peers_.end() ? nullptr : &it->second;
}

std::uint64_t RelayServer::NextId() {
    std::uint64_t id = 0;
    do {
        id = rng_();
    } while (id == 0 || peers_.find(id) != peers_.end());
    return id;
}

void RelayServer::RemovePeer(std::uint64_t session_id) {
    const auto peer_it = peers_.find(session_id);
    if (peer_it == peers_.end()) {
        return;
    }

    const auto room_id = peer_it->second.room_id;
    peers_.erase(peer_it);

    auto room_it = rooms_.find(room_id);
    if (room_it == rooms_.end()) {
        return;
    }
    auto &sessions = room_it->second;
    sessions.erase(std::remove(sessions.begin(), sessions.end(), session_id), sessions.end());
    if (sessions.empty()) {
        rooms_.erase(room_it);
    }
}

void RelayServer::RemoveEndpointDuplicates(const sockaddr_in &address) {
    const auto key = EndpointKey(address);
    std::vector<std::uint64_t> stale;
    for (const auto &[session_id, peer] : peers_) {
        if (EndpointKey(peer.address) == key) {
            stale.push_back(session_id);
        }
    }
    for (const auto session_id : stale) {
        RemovePeer(session_id);
    }
}

std::string RelayServer::EndpointKey(const sockaddr_in &address) const {
    return std::to_string(address.sin_addr.s_addr) + ":" + std::to_string(address.sin_port);
}

void RelayServer::PrintMetrics() {
    const auto now = std::chrono::steady_clock::now();
    if (last_metrics_ != std::chrono::steady_clock::time_point{} && now - last_metrics_ < std::chrono::seconds(10)) {
        return;
    }
    last_metrics_ = now;

    std::size_t active_rooms = 0;
    for (const auto &[_, sessions] : rooms_) {
        if (!sessions.empty()) {
            active_rooms++;
        }
    }

    std::cout << "metrics peers=" << peers_.size()
              << " rooms=" << active_rooms
              << " rx=" << datagrams_rx_
              << " tx=" << datagrams_tx_
              << " lan_relayed=" << lan_packets_relayed_
              << "\n";
}

} // namespace npshop::relay
