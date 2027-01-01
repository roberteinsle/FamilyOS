import type { Ingredient, Recipe, RecipeImport } from './api';
import { fold } from './text';

/** Every word must appear in the title, a tag or an ingredient, as in the search of the website. */
export function searchRecipes(recipes: Recipe[], query: string): Recipe[] {
  const words = fold(query).split(/\s+/).filter(Boolean);

  return recipes.filter((recipe) => {
    const text = fold([recipe.title, ...recipe.tags, ...recipe.ingredients.map((ingredient) => ingredient.name)].join(' '));

    return words.every((word) => text.includes(word));
  });
}

export function ingredientText({ amount, amount_max: max, unit, name, note }: Ingredient, format: (value: number) => string): string {
  const range = [amount, max].filter((value) => value !== null && value !== undefined).map(format).join('–');

  return [range, unit, name, note ? `(${note})` : null].filter(Boolean).join(' ');
}

/** What an import is called before its recipe has a title: "tiktok.com" for a link. */
export function importName({ draft, source_url: url }: RecipeImport): string | null {
  return draft?.title ?? url?.match(/^https?:\/\/(?:www\.)?([^/?#:]+)/i)?.[1] ?? null;
}
