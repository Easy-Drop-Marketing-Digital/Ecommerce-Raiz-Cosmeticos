# Kaizen Cosméticos — identidade visual

## Cores (as mesmas do print enviado pelo cliente)

| Cor | Código | Uso |
|---|---|---|
| Vinho escuro | `#4A202A` | logo, textos, faixa do topo, botões escuros |
| Vinho | `#76172C` | selo "Economize", destaque da logo, hover |
| Rosa | `#D33464` | botão principal, links, contador do carrinho |
| Rosé claro | `#F1DFDD` | rodapé, fundos suaves, texto sobre fundo escuro |
| Rosé fundo | `#F7EEED` | blocos de fundo |
| Borda | `#E8CDD5` | linhas e bordas |
| Texto secundário | `#6D3D4D` / `#9A6B78` | descrições e textos menores |

Tipografia: **Bricolage Grotesque** (logo e títulos) e **DM Sans** (textos). As duas são de licença livre (SIL OFL),
inclusive para logotipo. A loja carrega as fontes sozinha (bunny fonts), não precisa instalar nada.

## Arquivos prontos (`arquivos/`)

| Arquivo | Uso |
|---|---|
| `logo-kaizen.png` | Logo principal "KAIZEN COSMÉTICOS" (fundo claro): loja, checkout, e-mails, documentos |
| `logo-kaizen-clara.png` | Versão clara para fundos escuros |
| `logo-kaizen-sem-slogan.png` | Só "KAIZEN" |
| `simbolo-*.png` | Símbolo "K" (16 a 512 px): ícones, etiqueta, app |
| `favicon.ico`, `apple-touch-icon.png` | Ícone da aba do navegador e do celular |
| `perfil-redes-500.png` | Foto de perfil do Instagram/Facebook/WhatsApp |
| `compartilhamento-1200x630.png` | Imagem que aparece ao compartilhar o link no WhatsApp/Facebook |
| `home/hero-*.png` (1920×720 e celular 828×1240) e `home/bloco-*.png` (1100×810) | Banners próprios da home: modelo gerada por IA + fotos reais dos nossos produtos na frente |

Tudo isso entra na loja pelo comando `php artisan db:seed --class=RaizStorefrontSeeder`.
Para trocar um banner depois: **Admin → Loja online → Página inicial** (tipos "Banner grande", "Blocos com imagem",
"Faixa de frases rolando" e "Colunas de texto").

## Regerar

Com Node e o Google Chrome instalados:

```powershell
node gerar-marca.js
```

Textos e cores da logo ficam no próprio `gerar-marca.js`.

Banners da home (precisa também do PHP; usa as fotos dos produtos que já estão na loja):

```powershell
node gerar-banners.js
```

As fotos das modelos ficam em `fotos-ia/` (geradas por IA no Canva, exclusivas da Raiz, sem nenhuma marca nem produto). O script recorta o fundo branco das fotos dos produtos (`recortar.php`) e coloca os produtos na frente de cada modelo. Para trocar produtos, cores ou posições, mexa na parte "Banners" do `gerar-banners.js`. O texto e o botão não ficam na imagem: são escritos pela loja e mudam no admin.
