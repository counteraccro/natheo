import { describe, expect, it } from 'vitest';
import apiTokenModule from '@admin/Modules/ApiToken/module';
import { apiTokenCollection, apiTokenForm } from '@admin/Modules/ApiToken/screens';
import { API_TOKEN_ROLES, API_TOKEN_SCOPES, scopeOf } from '@admin/Modules/ApiToken/apiTokenTypes';
import { pendingSecret, secretOf } from '@admin/Modules/ApiToken/apiTokenSecret';
import type { AdminApiToken } from '@/ts/Admin/Api/AdminApiToken.type';

const catalogues = import.meta.glob<string>('/translations/api_token+intl-icu.*.yaml', {
  eager: true,
  query: '?raw',
  import: 'default',
});

const sources = import.meta.glob<string>('/assets/vue/Components/Admin/Modules/ApiToken/*.vue', {
  eager: true,
  query: '?raw',
  import: 'default',
});

/** Clés du catalogue, une par ligne « clé: valeur » */
const catalogue = (locale: string): Set<string> =>
  new Set(catalogues[`/translations/api_token+intl-icu.${locale}.yaml`].split('\n').map((line) => line.split(':')[0]));

/** Clés des descriptions, des types et rôles, et des composants du module */
function keysOf(): string[] {
  const keys = [
    apiTokenCollection.title,
    apiTokenCollection.description!,
    apiTokenCollection.create!.label,
    ...apiTokenCollection.columns.map((column) => column.label),
    ...Object.values(apiTokenCollection.messages),
    ...Object.values(apiTokenForm.title),
    ...Object.values(apiTokenForm.description!),
    ...Object.values(apiTokenForm.messages),
    ...API_TOKEN_SCOPES.flatMap((scope) => [scope.label, scope.help, scope.description]),
    ...API_TOKEN_ROLES.flatMap((role) => [role.label, role.help]),
    ...Object.values(sources).flatMap((source) =>
      [...source.matchAll(/t\('(api_token\.[a-z_.]+)'/g)].map((match) => match[1])
    ),
  ];
  apiTokenForm.sections.forEach((section) => {
    keys.push(section.title);
    if (section.description) keys.push(section.description);
    section.fields.forEach((field) => {
      if (field.label) keys.push(field.label);
      if (field.help) keys.push(field.help);
    });
  });
  return keys;
}

describe('module Tokens d’API', () => {
  it('déclare la liste, la création et l’édition', () => {
    expect(apiTokenModule.id).toBe('api_token');
    expect(apiTokenModule.domains).toEqual(['api_token']);
    expect(apiTokenModule.routes.map((route) => [route.name, route.path])).toEqual([
      ['api_token_index', '/api-tokens'],
      ['api_token_new', '/api-tokens/new'],
      ['api_token_edit', '/api-tokens/:id(\\d+)'],
    ]);
  });

  it.each(['fr', 'en', 'es'])('traduit chaque clé des écrans en %s', (locale) => {
    const messages = catalogue(locale);
    expect(keysOf().filter((key) => !messages.has(key))).toEqual([]);
  });

  it('lit le type de la liste dans l’adresse', () => {
    expect(scopeOf('public')).toBe('public');
    expect(scopeOf('back_office')).toBe('back_office');
    expect(scopeOf('interne')).toBeNull();
    expect(scopeOf(undefined)).toBeNull();
  });

  it('reprend le type de la liste d’où vient la création', () => {
    expect(apiTokenForm.initial({ scope: 'back_office' }).scope).toBe('back_office');
    expect(apiTokenForm.initial({}).scope).toBe('public');
  });

  it('montre le type à la création seulement et le rôle aux tokens publics', () => {
    const fields = apiTokenForm.sections[0].fields;
    const scope = fields.find((field) => field.name === 'scope')!;
    const role = fields.find((field) => field.name === 'role')!;
    expect(scope.visibleWhen!({ scope: 'public' })).toBe(true);
    expect(scope.visibleWhen!({ id: 4, scope: 'public' })).toBe(false);
    expect(role.visibleWhen!({ scope: 'public' })).toBe(true);
    expect(role.visibleWhen!({ scope: 'back_office' })).toBe(false);
  });

  it('garde la valeur du token créé pour sa fiche jusqu’à la fermeture du dialogue', async () => {
    await apiTokenForm.afterCreate!({ id: 7, token: 'secret' } as AdminApiToken);
    expect(secretOf(8)).toBeNull();
    expect(secretOf(7)).toBe('secret');
    expect(secretOf(7)).toBe('secret');

    pendingSecret.value = null;
    await apiTokenForm.afterCreate!({ id: 9, token: null } as AdminApiToken);
    expect(secretOf(9)).toBeNull();
  });
});
