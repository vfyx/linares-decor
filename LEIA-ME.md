# Site Linares Decor

Site institucional com galeria de trabalhos, botões de WhatsApp e painel administrativo.
Feito em **PHP 8.1+**, **Tailwind CSS** e **JavaScript**, sem banco de dados: todo o conteúdo fica na pasta `data/`.

## Estrutura

```
index.php            Página do site
assets/site.js       Galeria, filtros, lightbox, formulário → WhatsApp
assets/logo-linares-*.png  Logo oficial (branca e escura) e favicon
admin/               Painel (login, trabalhos, serviços, depoimentos, informações, senha)
includes/            Funções, logo e conteúdo inicial (seed)
data/                Conteúdo salvo pelo painel (criado automaticamente)
uploads/             Fotos enviadas pelo painel
```

## Como publicar

1. Envie a pasta inteira para a hospedagem (Hostinger, HostGator, Locaweb etc.) com PHP 8.1 ou superior.
2. A pasta `data/` e a pasta `uploads/` precisam ter permissão de escrita (755 ou 775).
3. Acesse `seudominio.com.br/admin/`. No **primeiro acesso** o painel pede para criar usuário e senha.

## Rodar no computador

```
php -d upload_max_filesize=16M -d post_max_size=128M -S 127.0.0.1:8093 -t linares-decor
```
Depois abra http://127.0.0.1:8093

## Usando o painel

- **Trabalhos**: adicione fotos de serviços concluídos, escolha categoria, a foto de capa e se é destaque (aparece primeiro na galeria; o destaque mais recente fica grande). Se enviar uma **foto de antes** (opcional), o site mostra um comparador “antes e depois” com a capa.
- **Serviços**: textos e fotos dos cards de serviço (cortinas, persianas, toldos...).
- **Depoimentos**: só aparecem no site quando houver pelo menos um.
- **Informações do site**: WhatsApp, telefone, endereço, horário, textos, fotos do topo e “Sobre”, e o **aviso no topo** (ex.: férias).
- **Acesso**: troca de usuário e senha.

As fotos que vêm de exemplo são do Instagram da Linares Decor (@linares_decor).

## Observações técnicas

- Os dados ficam em `data/*.json.php`, que o navegador não consegue abrir mesmo em servidores sem `.htaccess`.
- `uploads/.htaccess` impede executar scripts enviados; o painel aceita só JPG, PNG e WEBP até 16 MB e reduz fotos grandes para 2000 px, já no aparelho de quem envia. O arquivo `.user.ini` pede esses limites à hospedagem.
- O Tailwind é carregado via CDN (`@tailwindcss/browser`). Para máxima performance em produção, dá para gerar um CSS compilado com o Tailwind CLI.
