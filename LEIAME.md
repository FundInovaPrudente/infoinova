# InfoInova — nova versão

Laravel 12 + Blade, usando **o mesmo banco MySQL** do sistema antigo (nenhuma tabela foi alterada).

## Como rodar

1. Importe o dump no MySQL (banco `infoinova` do `.env`):
   `mysql -u infoinova -p infoinova < infoino_infoinova.sql`
2. Crie as tabelas de apoio do Laravel (sessões, cache, filas — não mexem nas tabelas do sistema):
   `php artisan migrate`
3. Link dos arquivos enviados: `php artisan storage:link`
4. Front-end: `npm install` e `npm run build` (ou `npm run dev` durante o desenvolvimento)
5. `php artisan serve` e entre com o mesmo usuário/e-mail e senha de antes.

## O que mudou por baixo

- Login usa a tabela `usuarios` (coluna `senha`, bcrypt) — as senhas atuais continuam valendo.
- `created_by` / `modified_by` continuam sendo preenchidos com o nome de quem fez a alteração.
- Excluir usuário ou empresa agora **desativa** (as chaves do banco apagariam reservas e afastamentos em cascata).
  Tipos/modalidades em uso também não podem ser excluídos pelo mesmo motivo.
- Nova reserva/edição bloqueia choque de horário na mesma sala.

## Onde ajustar

- `config/infoinova.php` — o que cada função acessa, horários dos períodos (manhã/tarde/noite), status.
- `INFOINOVA_LEGACY_URL` no `.env` — para mostrar fotos e anexos que ainda estão no servidor antigo.
- Visual: `resources/css/app.css` (variáveis de cor no topo). Ícones: `resources/views/components/icon.blade.php`.
