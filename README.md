# Zeus Comandos — Shadow Sistemas

Site institucional da **Zeus Comandos | Shadow Sistemas**, especializada em quadros de comando eletrônico para elevadores (Zeus VVVF), conserto e reparo de placas eletrônicas e assistência técnica especializada.

---

## 🚀 Como publicar no GitHub Pages

Este repositório já está 100% preparado para publicação no GitHub Pages (com `.nojekyll`, página `404.html`, rotas relativas por âncoras e workflow automático do GitHub Actions).

### Passo a Passo

1. **Crie um novo repositório no GitHub**:
   - Acesse [github.com/new](https://github.com/new)
   - Nomeie o repositório (ex: `zeus` ou `zeus-comandos`)
   - Deixe o repositório como **Público** (para GitHub Pages gratuito)
   - **Não** inicialize com README ou .gitignore (já criamos localmente)
   - Clique em **Create repository**

2. **Vincule o repositório local e envie os arquivos**:
   No terminal, dentro da pasta do projeto:
   ```bash
   git remote add origin https://github.com/SEU-USUARIO/zeus.git
   git branch -M main
   git push -u origin main
   ```
   *(Substitua `SEU-USUARIO` pelo seu usuário do GitHub)*

3. **Ativar o GitHub Pages**:
   - No GitHub, acesse a aba **Settings** do seu repositório.
   - No menu lateral esquerdo, clique em **Pages** (dentro da seção *Code and automation*).
   - Em **Build and deployment > Source**, selecione:
     - **GitHub Actions** (recomendado — o arquivo `.github/workflows/deploy.yml` fará o deploy automático a cada commit).
     - *Ou* **Deploy from a branch** > branch `main` > pasta `/ (root)` > clique em **Save**.
   - Em poucos segundos, o GitHub Pages fornecerá o link publicado:
     `https://SEU-USUARIO.github.io/zeus/`

---

## 🛠️ Tecnologias Utilizadas

- **HTML5 semântico**
- **Tailwind CSS 3.4** (via CDN)
- **CSS Customizado** (`css/style.css`): Efeitos de neon LED, scanlines, gradientes e animações
- **JavaScript Moderno** (`js/scripts.js` + scripts inline): Simulação de indicador de andar e frequência, micro-assistente virtual WhatsApp, animações de scroll reveal e efeito parallax
- **Google Fonts** (Inter & Roboto Mono) + **Material Symbols**

---

## 💻 Teste Local

Para testar o site localmente sem necessidade de servidor web complexo:

- **Com Python 3**:
  ```bash
  python -m http.server 8000
  ```
  Acesse `http://localhost:8000`

- **Com VS Code**:
  Utilize a extensão **Live Server** e clique em "Go Live".

- **Direto no navegador**:
  Basta dar um duplo clique no arquivo `index.html`.
