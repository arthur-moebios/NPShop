# Build And Run

## Relay Server

Linux:

```sh
cmake -S backend-relay -B backend-relay/build -DCMAKE_BUILD_TYPE=Release
cmake --build backend-relay/build
./backend-relay/build/npshop-relay --host 0.0.0.0 --port 28080
```

The relay listens on UDP `28080` by default.

Docker:

```sh
docker compose build npshop-relay
docker compose up -d npshop-relay
python3 tests/relay_smoke.py --host 127.0.0.1 --port 28080
docker compose logs -f npshop-relay
```

VPS currently tested through SSH alias `npshop`:

```sh
ssh -o RemoteCommand=none -o RequestTTY=no npshop
cd /var/www/npshop
docker compose build npshop-relay
docker compose up -d npshop-relay
python3 tests/relay_smoke.py --host 127.0.0.1 --port 28080
```

External reachability test from a client machine:

```sh
python tests/relay_smoke.py --host <relay-host> --port 28080
```

## Sysmodule

Build from an Atmosphère/devkitA64 environment:

```sh
make -C sysmodule nx_release
```

Install outputs under the Atmosphère titles layout according to your existing packaging flow, then copy:

```text
sysmodule/config/config.json -> sdmc:/config/npshoponline/config.json
```

## Configuration

```json
{
  "enabled": true,
  "relay_host": "203.0.113.10",
  "relay_port": 28080,
  "room_id": "default",
  "nickname": "SwitchUser",
  "log_level": "debug",
  "mtu": 1200,
  "relay_only": true,
  "capture_ports": [11451, 5000, 5001, 6666]
}
```

`capture_ports` is an MVP extension so the sysmodule can restrict LAN capture to known game/discovery UDP ports.

For the current sysmodule build, `relay_host` must be a numeric IPv4 address. DNS resolution belongs in the later `bsd:*`/resolver integration layer.

## Tests

```sh
cmake -S tests/protocol -B tests/protocol/build
cmake --build tests/protocol/build
ctest --test-dir tests/protocol/build
```
