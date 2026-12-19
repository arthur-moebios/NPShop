#pragma once

#include <chrono>
#include <cstdint>
#include <netinet/in.h>
#include <random>
#include <string>
#include <unordered_map>
#include <vector>

#include "npshop_protocol.hpp"

namespace npshop::relay {

struct RelayConfig {
    std::string bind_host = "0.0.0.0";
    std::uint16_t port = 28080;
    std::chrono::seconds peer_timeout{30};
};

struct Peer {
    sockaddr_in address{};
    std::uint64_t session_id{};
    std::uint64_t peer_id{};
    std::string room_id;
    std::string nickname;
    std::uint16_t mtu = protocol::MaxLanPayloadSize;
    std::uint64_t packets_rx = 0;
    std::uint64_t packets_tx = 0;
    std::chrono::steady_clock::time_point last_seen{};
};

class RelayServer {
public:
    explicit RelayServer(RelayConfig config);
    int Run();

private:
    void HandleDatagram(const std::uint8_t *data, std::size_t size, const sockaddr_in &from);
    void HandleHello(const protocol::Header &header, const std::uint8_t *payload, std::size_t size, const sockaddr_in &from);
    void HandleLanUdp(const protocol::Header &header, const std::uint8_t *data, std::size_t size);
    void SendPacket(const sockaddr_in &to, protocol::PacketType type, std::uint64_t session_id,
                    std::uint64_t peer_id, std::uint64_t sequence, const void *payload, std::uint16_t payload_size);
    void CleanupExpiredPeers();
    Peer *FindPeer(std::uint64_t session_id);
    void RemovePeer(std::uint64_t session_id);
    void RemoveEndpointDuplicates(const sockaddr_in &address);
    std::string EndpointKey(const sockaddr_in &address) const;
    void PrintMetrics();
    std::uint64_t NextId();

    RelayConfig config_;
    int socket_fd_ = -1;
    std::mt19937_64 rng_;
    std::chrono::steady_clock::time_point last_metrics_{};
    std::uint64_t datagrams_rx_ = 0;
    std::uint64_t datagrams_tx_ = 0;
    std::uint64_t lan_packets_relayed_ = 0;
    std::unordered_map<std::uint64_t, Peer> peers_;
    std::unordered_map<std::string, std::vector<std::uint64_t>> rooms_;
};

} // namespace npshop::relay
