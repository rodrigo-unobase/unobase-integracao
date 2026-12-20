import { api, mensagemDeErro } from '../api.js';
import { config } from '../config.js';
import { plural } from '../formato.js';

// <div x-data="unobaseGaleria({ unidade: 586 })"></div>  (ou ?unidade=586 no endereço)
// Fotos, título, características e descrição da unidade. Opções: descricao (padrão true), video (padrão true).
export function galeria(opcoes = {}) {
  return {
    u: null,
    foto: 0,
    carregando: true,
    erro: '',
    mostrarDescricao: opcoes.descricao !== false,
    mostrarVideo: opcoes.video !== false,

    async init() {
      const id = String(opcoes.unidade || new URLSearchParams(window.location.search).get(config().parametros.unidade) || '');
      if (!id) {
        this.erro = 'Unidade não informada.';
        this.carregando = false;

        return;
      }
      try {
        this.u = await api('unidade', { id });
      } catch (erro) {
        this.erro = mensagemDeErro(erro);
      }
      this.carregando = false;
    },

    // Foto que não abre (ex.: excluída no Unobase e já apagada do site antes de os dados renovarem) sai da galeria.
    descartar(src) {
      const atual = this.u.imagens[this.foto];
      this.u.imagens = this.u.imagens.filter((s) => s !== src);
      const i = this.u.imagens.indexOf(atual);
      this.foto = i >= 0 ? i : 0;
    },

    mover(passo) {
      const total = this.u.imagens.length;
      this.foto = (this.foto + passo + total) % total;
    },

    caracteristicas() {
      const u = this.u;
      const lista = [];
      if (u.quartos) lista.push(plural(u.quartos, 'quarto', 'quartos'));
      if (u.banheiros) lista.push(plural(u.banheiros, 'banheiro', 'banheiros'));
      if (u.max_pessoas) lista.push(`até ${plural(u.max_pessoas, 'pessoa', 'pessoas')}`);
      if (u.area_privativa) lista.push(`${String(u.area_privativa).replace('.', ',')} m²`);

      return lista;
    },

    video() {
      return this.u && this.u.youtube && /^[\w-]{6,20}$/.test(this.u.youtube) ? `https://www.youtube-nocookie.com/embed/${this.u.youtube}` : null;
    },
  };
}

galeria.html = (T) => `
<section class="unb-componente unb-pilha">
  <div class="unb-esqueleto" style="min-height:240px" x-show="carregando"></div>
  <p class="${T.erro}" x-show="erro" x-text="erro"></p>
  <template x-if="u">
    <div class="unb-pilha">
      <div>
        <h2 class="${T.titulo}" x-text="u.titulo || ('Unidade ' + u.referencia)"></h2>
        <p class="${T.suave}" x-text="u.empreendimento.nome + ' · Ref. ' + u.referencia + (u.cidade ? ' · ' + u.cidade : '')"></p>
      </div>
      <div x-show="u.imagens.length">
        <div class="unb-galeria-principal">
          <img :src="u.imagens[foto]" @error="descartar(u.imagens[foto])" :alt="(u.titulo || u.referencia) + ', foto ' + (foto + 1)">
          <button type="button" class="unb-galeria-seta unb-anterior" x-show="u.imagens.length > 1" @click="mover(-1)" aria-label="Foto anterior">‹</button>
          <button type="button" class="unb-galeria-seta unb-proxima" x-show="u.imagens.length > 1" @click="mover(1)" aria-label="Próxima foto">›</button>
          <span class="unb-galeria-contador" x-text="(foto + 1) + ' / ' + u.imagens.length"></span>
        </div>
        <div class="unb-miniaturas" x-show="u.imagens.length > 1">
          <template x-for="(src, i) in u.imagens" :key="i">
            <button type="button" @click="foto = i" :aria-current="foto === i" :aria-label="'Foto ' + (i + 1)"><img :src="src" @error="descartar(src)" alt="" loading="lazy"></button>
          </template>
        </div>
      </div>
      <div class="unb-esqueleto" style="min-height:200px;animation:none" x-show="!u.imagens.length"></div>
      <ul class="unb-caracteristicas"><template x-for="c in caracteristicas()"><li x-text="c"></li></template></ul>
      <template x-if="mostrarDescricao">
        <div class="unb-pilha">
          <div class="unb-html" x-show="u.descricao" x-html="u.descricao"></div>
          <div class="unb-html" x-show="u.caracteristicas" x-html="u.caracteristicas"></div>
          <div class="unb-html" x-show="u.condicoes" x-html="u.condicoes"></div>
          <div class="unb-html unb-atencao" x-show="u.atencao"><strong>Atenção</strong><div x-html="u.atencao"></div></div>
        </div>
      </template>
      <template x-if="mostrarVideo && video()">
        <iframe class="unb-video" :src="video()" title="Vídeo da unidade" loading="lazy" allowfullscreen></iframe>
      </template>
    </div>
  </template>
</section>`;
