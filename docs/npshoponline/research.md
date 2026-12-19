# Research Notes

## switch-lan-play

`switch-lan-play` exposes the closest reference model for the MVP: a UDP room server, keepalive packets, cached destination forwarding, and room-wide broadcast when the destination is unknown. It is intentionally simpler than a VPN and matches NPShopOnline's relay-only scope.

Source: [spacemeowx2/switch-lan-play](https://github.com/spacemeowx2/switch-lan-play)

## Switch LAN / PIA

Public PIA notes describe LAN mode as UDP broadcast discovery rather than internet matchmaking. That supports the initial focus on broadcast/multicast UDP capture and rebroadcast.

Sources:

- [Nintendo Wiki: LAN Protocol](https://nintendo-wiki.pretendo.network/docs/pia/lan.html)
- [kinnay NintendoClients Wiki: PIA Overview](https://github.com/kinnay/NintendoClients/wiki/Pia-Overview)

## Atmosphère / libstratosphere

The implementation follows the repository's existing Stratosphere module build style and uses `ams::socket` over Horizon `bsd:*` services. The local tree already contains `SystemConfigLightDefault`, socket APIs, and examples in `tests/TestSocket`.

Sources:

- [Atmosphere-NX/Atmosphere](https://github.com/Atmosphere-NX/Atmosphere)
- Local examples: `tests/TestSocket/source/test.cpp`, `stratosphere/dmnt.gen2/source/dmnt2_transport_layer.cpp`

## Constraint Conclusion

The stable MVP path is selected UDP port capture plus relay/rebroadcast. Full game-transparent support for dynamic sockets should be implemented later as a targeted `bsd:*` MITM/service layer, still not as a VPN or virtual Ethernet stack.
