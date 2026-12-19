# LDN Relay UDP Protocol (NPShop MVP)

Formato do datagrama: JSON UTF-8.

Campos comuns:

- `api_key` (string, opcional)
- `op` (string)
- `console_id` (string, hex normalizado do `device_id`)
  - `device_id` tambem aceito como alias de `console_id`

## Operacoes

### `heartbeat`

Request:

```json
{
  "api_key": "...",
  "op": "heartbeat",
  "console_id": "0123ABCD4567EF89",
  "nickname": "SwitchA",
  "udp_port": 39000
}
```

Response (`ok=true`):

- `node_id`
- `server_time`
- `heartbeat_interval_seconds`
- `packet_ttl_seconds`

### `sessions`

Lista sessoes abertas.

Campos opcionais:

- `game_id`
- `region`
- `limit`

### `create_session`

Campos adicionais:

- `game_id`
- `max_peers`
- `region` (opcional)

Response:

- `id`
- `room_code`
- `status`

### `join_session`

Campos adicionais:

- `session_id` ou `room_code`

### `leave_session`

Campos adicionais:

- `session_id` ou `room_code`

### `relay`

Campos adicionais:

- `session_id` ou `room_code`
- `payload` (string)
- `to_console_id` (opcional, se ausente = broadcast para membros)

### `poll`

Campos adicionais:

- `session_id` ou `room_code`
- `after_packet_id`
- `limit` (opcional)

Response:

- `items[]` com `packet_id`, `from_node_id`, `payload`, `created_at`
- `next_after_packet_id`

## Erros

`ok=false` com `error`:

- `unauthorized`
- `invalid_json`
- `missing_op`
- `console_not_registered`
- `console_not_approved`
- `premium_required`
- `session_not_found`
- `session_closed`
- `session_full`
- `sender_not_in_session`
- `node_not_in_session`

