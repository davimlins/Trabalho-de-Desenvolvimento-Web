TechBancada - Loja de Informática

- Site de uma loja de informática: HTML, CSS e JavaScript no front-end, PHP no back-end e MySQL (via PDO) como banco.

- O JavaScript chama o PHP com "fetch" e o PHP responde em JSON.


	# Como rodar (XAMPP)
	
0. Link para abaixar o XAMPP: https://www.apachefriends.org/pt_br/index.html


1. Copie a pasta "Loja Informatica 3" para "htdocs" C:/xampp/htdocs/Loja Informatica 3

2. No XAMPP Ligue o Apache e o MySQL.

3. Copie e cole no navegador " http://localhost/phpmyadmin/ "

4. No phpMyAdmin, vá em "Importar" e envie "database/schema.sql". Ele cria o banco "loja_informatica", as tabelas e alguns dados de exemplo.

5. Se o seu MySQL tem senha ou outro usuário, ajuste as constantes no começo de "api/config.php".

6. Copie e cole " http://localhost/loja-informatica/ " no navegador. Não abra o HTML com duplo clique, porque o PHP só funciona através do servidor.

* Precisa de PHP 8.0 ou superior.


	# Contas de teste

- A senha das duas é "password".

- Administrador: " admin@techbancada.com "
- Cliente: " maria@email.com "


	# Estrutura


Loja Informatica 3/

- index.html, pages/     páginas (Home, Produtos, Cadastro, Login, Contato, Admin)

- css/style.css          estilos

- js/main.js             validação, eventos e chamadas AJAX

- database/schema.sql    banco MySQL

- api/

  * config.php         conexão PDO, sessão e validação
  
  * produtos.php       CRUD de produtos
  
  * categorias.php     CRUD de categorias
  
  * clientes.php       CRUD de clientes (só admin)
  
  * auth.php           cadastro, login, logout e sessão
  
  * contato.php        mensagens do formulário de contato


	# API de produtos

| Operação | Requisição | Quem pode |
|---|---|---|
| Create | `POST api/produtos.php` (JSON) | admin |
| Read | `GET api/produtos.php` (aceita `?q=`, `?categoria=`, `?ordem=`) ou `?id=` | todos |
| Update | `PUT api/produtos.php?id=1` (JSON) | admin |
| Delete | `DELETE api/produtos.php?id=1` | admin |
