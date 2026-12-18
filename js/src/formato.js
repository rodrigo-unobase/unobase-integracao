import { config } from './config.js';

export const dinheiro = (v) => (v === null || v === undefined ? '' : Number(v).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' }));

export const dataBR = (d) => (d ? d.split('-').reverse().join('/') : '');

export const plural = (n, um, varios) => `${n} ${n === 1 ? um : varios}`;

export const MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

/** "Dezembro de 2026" (só a primeira letra maiúscula). */
export const nomeMes = (mes, ano) => `${MESES[mes - 1][0].toUpperCase()}${MESES[mes - 1].slice(1)} de ${ano}`;

/** Data local AAAA-MM-DD (sem fuso: o calendário é o da imobiliária). */
export function iso(data) {
  const p = (n) => String(n).padStart(2, '0');

  return `${data.getFullYear()}-${p(data.getMonth() + 1)}-${p(data.getDate())}`;
}

export function somarDias(isoData, dias) {
  const [a, m, d] = isoData.split('-').map(Number);

  return iso(new Date(a, m - 1, d + dias));
}

/**
 * Link a partir de um modelo do site, ex.: "/imovel.php?unidade={id}&de={entrada}&ate={saida}". Valores
 * codificados; sem modelo = sem link.
 */
export function link(nome, dados) {
  const modelo = config().links[nome];
  if (!modelo) return null;

  return modelo.replace(/\{(\w+)\}/g, (_, chave) => encodeURIComponent(dados[chave] === undefined || dados[chave] === null ? '' : dados[chave]));
}

export function detalhesUnidade(u) {
  const partes = [`Ref. ${u.referencia}`];
  if (u.quartos) partes.push(plural(u.quartos, 'quarto', 'quartos'));
  if (u.max_pessoas) partes.push(`até ${plural(u.max_pessoas, 'pessoa', 'pessoas')}`);

  return partes.join(' · ');
}
