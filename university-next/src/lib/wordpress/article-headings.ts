import { stripHtml } from '@/lib/utils/html';

/** Keep existing article heading links working. */
export function addArticleHeadingAnchors(html: string, postId: number): string {
  let headingCount = 0;
  const reservedIds = new Set(
    Array.from(html.matchAll(/\sid="([^"]+)"/gi), (match) => stripHtml(match[1])),
  );
  const seenHeadingIds = new Set<string>();

  return html.replace(/<h([2-4])\b([^>]*)>([\s\S]*?)<\/h\1>/gi, (full, level: string, attributes: string, innerHtml: string) => {
    if (!stripHtml(innerHtml).trim()) return full;
    headingCount += 1;

    const existingId = attributes.match(/\sid=(["'])(.*?)\1/i);
    let id = existingId ? stripHtml(existingId[2]) : '';
    let generated = false;

    if (!id || seenHeadingIds.has(id)) {
      generated = true;
      const baseId = `article-heading-${postId}-${headingCount}`;
      id = baseId;
      for (let suffix = 2; reservedIds.has(id); suffix += 1) {
        id = `${baseId}-${suffix}`;
      }
    }

    reservedIds.add(id);
    seenHeadingIds.add(id);

    const nextAttributes = existingId && generated
      ? attributes.replace(/\sid=(["']).*?\1/i, ` id="${id}"`)
      : existingId ? attributes : `${attributes} id="${id}"`;

    return `<h${level}${nextAttributes}>${innerHtml}</h${level}>`;
  });
}
