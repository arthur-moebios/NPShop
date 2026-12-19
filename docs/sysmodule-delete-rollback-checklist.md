# Sysmodule Delete Queue - Rollback Checklist

1. Colocar maintenance mode antes do rollback (`php artisan down`).
2. Reverter deploy de aplicação para commit anterior que não referencia `action=delete_title`.
3. Rodar rollback da migration:
   - `php artisan migrate:rollback --path=database/migrations/2026_03_20_150000_add_delete_fields_to_sysmodule_install_jobs_table.php`
4. Confirmar remoção de colunas/índices novos em `sysmodule_install_jobs`:
   - `title_id`
   - `delete_mode`
   - `idempotency_key`
   - `sysmod_jobs_device_action_title_status_idx`
5. Invalidar caches de rota/config/view:
   - `php artisan optimize:clear`
6. Validar rapidamente contratos críticos:
   - `POST /api/consoles/ldn-relay/assignment/pull` retorna `install_stream`/`idle` sem erro
   - `POST /api/consoles/sysmodule/install/progress` segue aceitando updates
   - `/devices` renderiza sem blocos de exclusão
7. Subir aplicação (`php artisan up`) e monitorar logs por 15 minutos:
   - erros de coluna inexistente em `sysmodule_install_jobs`
   - erros 5xx nas rotas de fila sysmodule

## Observações
- Jobs de exclusão enfileirados antes do rollback deixam de ser reconhecidos pelo código antigo.
- Se houver necessidade de preservar histórico, exportar `sysmodule_install_jobs` antes de rollback.
