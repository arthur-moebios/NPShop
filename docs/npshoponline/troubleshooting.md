# Troubleshooting

## No Peers Visible

- Confirm every Switch uses the same `room_id`.
- Confirm UDP `relay_port` is reachable from the internet.
- Use a numeric IPv4 address in `relay_host` for this MVP build.
- Check `sdmc:/npshoponline/logs/npshoponline.log`.
- Start with one known capture port and add more only after seeing traffic.

## High Latency

- Keep `mtu` at or below `1200`.
- Prefer a relay in the same region as the players.
- Avoid Wi-Fi power saving and congested 2.4 GHz networks.

## Game Does Not Discover Rooms

The MVP only captures configured UDP ports. Some games may use dynamic ports or Horizon services that require the future `bsd:*` MITM path. Add debug logging around `sendto`/`recvfrom` in the MITM layer before broadening capture.

## Production Security

Do not expose plaintext development relay mode for public rooms. Require libsodium-backed room/session keys before hosting unknown clients.
