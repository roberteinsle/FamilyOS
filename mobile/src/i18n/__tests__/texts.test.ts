import de from '../de.json';
import en from '../en.json';
import es from '../es.json';
import fr from '../fr.json';

const placeholders = (text: string) => (text.match(/\{\w+\}/g) ?? []).sort();

test.each(Object.entries({ de, fr, es }))('%s has every text with the same placeholders', (_, texts) => {
  expect(Object.keys(texts)).toEqual(Object.keys(en));
  for (const [key, text] of Object.entries(texts)) {
    expect([key, placeholders(text)]).toEqual([key, placeholders(en[key as keyof typeof en])]);
  }
});
