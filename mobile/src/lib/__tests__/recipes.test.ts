import type { Recipe, RecipeImport } from '../api';
import { importName, ingredientText, searchRecipes } from '../recipes';

const recipe = (title: string, ingredients: string[], tags: string[] = []) =>
  ({ title, tags, ingredients: ingredients.map((name) => ({ name, amount: null, unit: null, note: null })) }) as unknown as Recipe;

const recipes = [recipe('Käsespätzle', ['Mehl', 'Bergkäse']), recipe('Pfannkuchen', ['Mehl', 'Milch'], ['schnell'])];

test('finds recipes by title, ingredient and tag, with or without accents', () => {
  const titles = (query: string) => searchRecipes(recipes, query).map((found) => found.title);

  expect(titles('')).toHaveLength(2);
  expect(titles('kase')).toEqual(['Käsespätzle']);
  expect(titles('mehl MILCH')).toEqual(['Pfannkuchen']);
  expect(titles('schnell')).toEqual(['Pfannkuchen']);
  expect(titles('pizza')).toEqual([]);
});

test('writes ingredients as one line', () => {
  expect(ingredientText({ amount: 500, unit: 'g', name: 'Mehl', note: 'gesiebt' }, String)).toBe('500 g Mehl (gesiebt)');
  expect(ingredientText({ amount: 1, amount_max: 2, unit: 'Scheiben', name: 'Brot', note: null }, String)).toBe('1–2 Scheiben Brot');
  expect(ingredientText({ amount: null, unit: null, name: 'Salz', note: null }, String)).toBe('Salz');
});

test('names an import after its recipe, its website or not at all', () => {
  const entry = (more: Partial<RecipeImport>) => ({ draft: null, source_url: null, ...more }) as RecipeImport;

  expect(importName(entry({ source_url: 'https://www.tiktok.com/@erika/video/1', draft: { title: 'Linsensuppe' } as RecipeImport['draft'] }))).toBe('Linsensuppe');
  expect(importName(entry({ source_url: 'https://www.tiktok.com/@erika/video/1' }))).toBe('tiktok.com');
  expect(importName(entry({}))).toBeNull();
});
