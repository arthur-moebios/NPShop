# NPShopOnline Architecture

NPShopOnline is a relay-only LAN tunneling sysmodule for Atmosphère. The MVP goal is narrow: move selected Switch LAN UDP discovery/session traffic across the internet without creating a VPN, virtual Ethernet adapter, TAP/TUN stack, or full Tailscale-style overlay.

## Components

- `sysmodule/`: Atmosphère/libstratosphere system module named `npshoponline`.
- `protocol/`: shared UDP envelope definitions and packet types.
- `backend-relay/`: Linux C++20 UDP relay with room and peer tracking.
- `tests/protocol/`: host-side protocol layout tests.

## Packet Flow

```mermaid
flowchart LR
    GameA["Game LAN UDP"] --> CaptureA["npshoponline UDP capture policy"]
    CaptureA --> EncA["NPShopOnline envelope"]
    EncA --> Relay["VPS UDP relay"]
    Relay --> EncB["NPShopOnline envelope"]
    EncB --> InjectB["local UDP rebroadcast"]
    InjectB --> GameB["Remote game sees LAN-like UDP"]
```

## Sysmodule Lifecycle

1. Atmosphère boots `npshoponline` as a system module.
2. The module initializes `sm`, verifies the libstratosphere API, and loads `sdmc:/config/npshoponline/config.json`.
3. Logging starts through `svcOutputDebugString` and optional `sdmc:/npshoponline/logs/npshoponline.log`.
4. The relay client prepares a `Hello` packet for the configured relay room.
5. UDP capture binds only configured LAN/game ports.
6. The event loop sends keepalives, reads capture sockets, forwards matching UDP datagrams, and rebroadcasts relay traffic locally.
7. Locally rebroadcast relay packets are temporarily fingerprinted so the capture sockets do not immediately echo them back to the relay.

## Interception Strategy

The MVP intentionally avoids global packet interception. The first practical layer is socket-level capture on known UDP broadcast/multicast ports with `SO_REUSEADDR`, `SO_BROADCAST`, and nonblocking reads. That can support LAN discovery patterns while keeping RAM and CPU low.

For broader game compatibility, the future Atmosphère integration point is a `bsd:*` MITM/service shim that observes `sendto`/`recvfrom` metadata for specific title processes and ports. That is separate from a VPN: it still only forwards selected UDP datagrams and does not synthesize Ethernet, ARP, routing, or a full IP stack.

## Relay

The relay keeps:

- room id -> session ids
- session id -> peer endpoint, nickname, liveness, counters
- timeout cleanup after 30 seconds without packets
- reconnect cleanup for the same UDP endpoint
- periodic metrics for active peers, rooms, RX/TX datagrams, and LAN packets relayed

`LanUdp` packets are forwarded to all other peers in the same room. Later revisions can add destination cache routing similar to switch-lan-play.

## Security

The protocol reserves a libsodium `SecretBox` capability. The backend build probes for libsodium and currently falls back to plaintext development mode if it is unavailable. Production should require a room/session key before accepting non-local traffic.

Phase 2 should introduce:

- relay static public keys
- X25519 ephemeral client keys
- per-session `crypto_secretbox` keys
- replay windows by session id and sequence

## Compatibility Notes

Known LAN-heavy patterns:

- PIA LAN mode uses UDP broadcast discovery.
- switch-lan-play relays IPv4-like payloads and broadcasts unknown destinations to a room.
- Horizon socket access goes through `bsd:u`, `bsd:s`, and related socket services.

Games to validate first:

- Mario Kart 8 Deluxe
- Super Smash Bros. Ultimate
- Minecraft
- Splatoon LAN mode

## Future P2P Hooks

The protocol keeps peer/session ids and packet types stable so Phase 2 can add hole punching, relay fallback, QoS, regional relays, public rooms, friends/presence, compression, and Tesla overlay status without breaking the MVP envelope.
