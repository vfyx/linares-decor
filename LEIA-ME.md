# Site Linares Decor

Site institucional com galeria de trabalhos, botões de WhatsApp e painel administrativo.
Executado em **Node.js 22**, **Express**, **EJS**, **Tailwind CSS** e **JavaScript**, armazenando o conteúdo em arquivos JSON na pasta `data/`.

## Estrutura

```
server.ts            Servidor Express (site público, painel administrativo, uploads e autenticação)
src/store.ts         Leitura/gravação de dados JSON, validações de imagem e utilitários
views/               Templates EJS (site público e painel administrativo)
assets/site.js       Galeria, filtros, lightbox e formulário → WhatsApp
assets/logo*.svg     Logo (símbolo, versão clara e escura) e favicon
seed/                Conteúdo inicial carregado automaticamente na primeira execução
data/                Conteúdo salvo pelo painel (criado automaticamente)
uploads/             Fotos do portfólio e envios do painel
```

## Como rodar

```bash
npm install
npm run dev
```

O servidor inicia na porta `3000` (`http://0.0.0.0:3000`).

## Usando o painel

- Acesse `/admin/`. No **primeiro acesso**, o painel pede para criar usuário e senha.
- **Trabalhos**: adicione fotos de serviços concluídos, escolha categoria, a foto de capa e se aparece em destaque.
- **Serviços**: textos e fotos dos cards de serviço (cortinas, persianas, toldos...).
- **Depoimentos**: só aparecem no site quando houver pelo menos um.
- **Informações do site**: WhatsApp, telefone, endereço, horário, textos, fotos do topo e "Sobre", e o **aviso no topo**.
- **Acesso**: troca de usuário e senha.
