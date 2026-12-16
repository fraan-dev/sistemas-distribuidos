# Arquitetura do LabsReserva

| Aplicação | Responsabilidade |
|---|---|
| Laravel, porta 8000 | Telas Blade, sessão, API, Swagger e persistência no SQLite |
| SistAUT, porta 3000 | Login, validação do JWT pelo Passport e cálculo de disponibilidade |

## Cadastro individual

O formulário público em `/cadastro` envia os dados ao Laravel, que chama `POST /usuarios/signup` no Express. Cada usuário recebe um UUID. O arquivo local `sistaut/data/usuarios.json` armazena nome, e-mail normalizado e hash bcrypt junto ao identificador. O SQLite do Laravel mantém laboratórios, reservas e sessões. A chave `sisaut_usuario_id` liga cada reserva ao usuário do SistAUT.

## Fluxo de uma consulta

1. O navegador envia o formulário a `POST /login`. Um cliente externo usa `POST /api/usuarios/signin` com JSON. O Laravel chama `POST /usuarios/signin` no Express.
2. O Laravel guarda `res.token` na sessão web. Na API, o cliente recebe o JWT e envia `Authorization: Bearer <JWT>` em cada operação protegida.
3. O middleware consulta `GET /usuarios/autenticacao` e lê `idusuario`. Sem autorização, a API responde 401 e a navegação protegida exige login.
4. O Laravel busca os horários do laboratório e do dia, envia apenas os intervalos e a consulta em JSON para `POST /laboratorios/{laboratorio}/disponibilidade` com o mesmo JWT. O Passport protege a rota.
5. O Express devolve `disponivel` como booleano. Há conflito se o início solicitado antecede o fim da reserva e o fim solicitado ultrapassa o início dela. Horários consecutivos são permitidos.
6. O Laravel apresenta o resultado. Ao criar ou alterar uma reserva, confere novamente conflitos no banco antes de gravar. A listagem e as alterações de reservas consideram o titular.

## Comparação com o AdotaPet do Juan

No AdotaPet, o React guarda o JWT no armazenamento local do navegador e usa o token ao chamar a API de animais. No LabsReserva, a sessão Laravel guarda o JWT da interface web. O middleware e o Passport validam a autorização antes da operação protegida. Os dois exemplos usam HTTP e JSON. Aqui o próprio Express oferece o novo serviço de disponibilidade.

## Limites da demonstração

O JWT contém o UUID e expira em uma hora. O Passport recusa tokens antigos sem expiração. O logout encerra a sessão web, sem revogação antecipada das cópias do JWT. Preserve o arquivo de usuários. Criar uma conta com o mesmo e-mail após perder o arquivo gera outro UUID. Reservas anteriores continuam bloqueando os intervalos originais. O JSON local pressupõe uma única instância Express em ambiente acadêmico. Veja o [roteiro de testes](fluxo-de-testes.md).
