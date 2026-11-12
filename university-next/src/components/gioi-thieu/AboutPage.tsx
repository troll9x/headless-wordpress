import type { Metadata } from 'next';
import Image from 'next/image';
import { notFound } from 'next/navigation';
import { connection } from 'next/server';
import Breadcrumb from '@/components/ui/Breadcrumb';
import { FRONTEND_URL } from '@/constants/api';
import { sanitizeMetaDescription, generateHeadlessMetadata } from '@/lib/seo/metadata';
import { sanitizeCmsHtml } from '@/lib/security/html';
import { getPageBySlug } from '@/lib/wordpress/pages';
import { getHeadlessSeoById } from '@/lib/wordpress/seo';
import { stripHtml } from '@/lib/utils/html';
import type { Locale } from '@/types/ngon-ngu';

const pageConfig = {
  vi: { slug: 'gioi-thieu', id: 279, path: '/gioi-thieu' },
  en: { slug: 'introduction', id: 49319, path: '/en/introduction' },
};
const HERO_IMAGE = 'https://cms.tlu.edu.vn/wp-content/uploads/2025/06/Toan-truong-scaled-1.webp';
const HISTORY_IMAGES = [
  'https://cms.tlu.edu.vn/wp-content/uploads/2025/07/Lich-su-cua-truong.webp',
  'https://cms.tlu.edu.vn/wp-content/uploads/2025/07/Lich-su-cua-truong-1.webp',
];
function section(html: string, start: string, end: string): string {
  const startAt = html.indexOf(start);
  if (startAt < 0) return '';
  const endAt = html.indexOf(end, startAt + start.length);
  return html.slice(startAt, endAt < 0 ? undefined : endAt);
}

function contentParagraphs(html: string): string[] {
  return [...html.matchAll(/<(p|li)\b[^>]*>([\s\S]*?)<\/\1>/gi)]
    .map((match) => {
      const text = sanitizeCmsHtml(match[2].replace(/\[[^\]]*\]/g, '').replace(/<br\s*\/?\s*>/gi, ' '));
      return match[1].toLowerCase() === 'li' ? `• ${text}` : text;
    })
    .filter((text) => stripHtml(text).trim().length > 8);
}

export async function getAboutMetadata(locale: Locale): Promise<Metadata> {
  const config = pageConfig[locale];
  const [page, seo] = await Promise.all([
    getPageBySlug(config.slug, locale),
    getHeadlessSeoById(config.id, locale),
  ]);
  const title = page ? stripHtml(page.title.rendered) : locale === 'en' ? 'Introduction' : 'Giới thiệu';
  return generateHeadlessMetadata(seo, {
    title,
    description: sanitizeMetaDescription(page?.excerpt.rendered, locale === 'en' ? 'Introduction to Thuyloi University.' : 'Giới thiệu Trường Đại học Thủy lợi.'),
    canonical: `${FRONTEND_URL}${config.path}`,
    locale,
    viUrl: `${FRONTEND_URL}${pageConfig.vi.path}`,
    enUrl: `${FRONTEND_URL}${pageConfig.en.path}`,
    imageUrl: HERO_IMAGE,
    imageAlt: title,
  });
}

export default async function AboutPage({ locale }: { locale: Locale }) {
  const isEn = locale === 'en';
  const config = pageConfig[locale];
  const text = (vi: string, en: string) => isEn ? en : vi;
  const historyTitle = text('Lịch sử của trường', 'History of TLU');
  const yearMarker = text('Năm 1979', 'In 1979');
  const presentTitle = text('Đại học Thủy lợi hiện tại', 'Thuyloi University today');
  await connection();
  const page = await getPageBySlug(config.slug, locale);
  if (!page) notFound();

  const title = stripHtml(page.title.rendered);
  const html = page.content.rendered;
  const intro = contentParagraphs(section(html, text('Giới thiệu về', 'Introduction to Thuyloi University'), historyTitle))[0];
  const historyStart = contentParagraphs(section(html, historyTitle, '[ux_image id=&#8221;1009'));
  const historyMiddle = contentParagraphs(section(html, '[ux_image id=&#8221;1010', yearMarker));
  const year1979 = html.indexOf(yearMarker);
  const historyEndStart = year1979 < 0 ? '' : html.slice(html.lastIndexOf('<p', year1979));
  const historyEnd = contentParagraphs(section(historyEndStart, '<p', '[ux_image id=&#8221;353'));
  const present = contentParagraphs(section(html, presentTitle, '[khoa_nganh_slider'))[0];
  const awards = contentParagraphs(section(html, text('DANH HIỆU', 'Honors and Prestigious Awards'), '[/section]'));
  const figures = [
    [text('24.000+', '24,000+'), text('Người học', 'Students')], ['500+', text('Đối tác trong và ngoài nước', 'Domestic and international partners')],
    ['95%', text('Sinh viên tốt nghiệp có việc làm', 'Graduate employment rate')], ['75+', text('Ngành học', 'Academic programs')],
    ['60%', text('Giảng viên tiến sĩ', 'Faculty with doctoral degrees')],
  ];
  return (
    <div className="min-h-screen bg-white text-slate-800">
      <section className="relative isolate flex min-h-[400px] items-end overflow-hidden sm:min-h-[510px]">
        <Image src={HERO_IMAGE} alt={text('Toàn cảnh Trường Đại học Thủy lợi', 'Thuyloi University campus')} fill priority sizes="100vw" className="object-cover" />
        <div className="absolute inset-0 bg-gradient-to-r from-[#061e65]/90 via-[#061e65]/60 to-transparent" />
        <div className="relative mx-auto w-full max-w-7xl px-4 pb-16 pt-24 sm:px-6 lg:px-8">
          <span className="border-l-4 border-amber-400 pl-3 text-sm font-bold uppercase tracking-[.2em] text-amber-300">{text('Từ năm 1959', 'Since 1959')}</span>
          <h1 className="mt-6 max-w-3xl font-heading text-4xl font-extrabold leading-tight text-white sm:text-6xl">{text('Giới thiệu về', 'Introduction to')}<br />{text('Trường Đại học Thủy lợi', 'Thuyloi University')}</h1>
          <p className="mt-6 max-w-xl text-lg leading-8 text-white/90">{text('Hơn sáu thập kỷ đào tạo, nghiên cứu và đóng góp cho sự phát triển của đất nước.', 'More than six decades of education, research and contributions to national development.')}</p>
        </div>
      </section>
      <div className="border-b border-slate-100 bg-slate-50"><div className="mx-auto max-w-7xl px-4 py-3 sm:px-6 lg:px-8"><Breadcrumb items={[{ label: text('Trang chủ', 'Home'), href: isEn ? '/en' : '/' }, { label: title }]} /></div></div>
      <section className="mx-auto max-w-5xl px-4 py-16 text-center sm:px-6 sm:py-24">
        <span className="text-sm font-bold uppercase tracking-[.2em] text-[#0118d8]">{text('Về chúng tôi', 'About us')}</span>
        <h2 className="mt-4 font-heading text-3xl font-extrabold text-[#10296b] sm:text-4xl">{text('Trường Đại học Thủy lợi', 'Thuyloi University')}</h2>
        {intro && <div className="mt-7 text-lg leading-9 text-slate-600" dangerouslySetInnerHTML={{ __html: intro }} />}
      </section>
      <section aria-labelledby="history-title" className="bg-[#071c77] text-white">
        <div className="grid lg:grid-cols-2">
          <div className="flex flex-col justify-center px-6 py-14 sm:px-12 lg:py-20">
            <span className="text-sm font-bold uppercase tracking-[.2em] text-amber-300">{text('Dấu mốc hình thành', 'Our beginnings')}</span>
            <h2 id="history-title" className="mt-4 font-heading text-3xl font-extrabold sm:text-4xl">{text('Lịch sử của trường', 'History of TLU')}</h2>
            <div className="mt-7 space-y-5 text-base leading-8 text-white/90">{historyStart.map((text, i) => <p key={i} dangerouslySetInnerHTML={{ __html: text }} />)}</div>
          </div>
          <div className="relative min-h-[320px] lg:min-h-[520px]"><Image src={HISTORY_IMAGES[0]} alt={text('Tư liệu lịch sử Trường Đại học Thủy lợi', 'Historical photograph of Thuyloi University')} fill sizes="(max-width: 1024px) 100vw, 50vw" className="object-cover" /></div>
          <div className="relative min-h-[320px] lg:min-h-[500px]"><Image src={HISTORY_IMAGES[1]} alt={text('Hoạt động và cơ sở của Trường trong tư liệu lịch sử', 'University activities and facilities in historical photographs')} fill sizes="(max-width: 1024px) 100vw, 50vw" className="object-cover" /></div>
          <div className="flex flex-col justify-center px-6 py-14 sm:px-12 lg:py-20"><span className="text-sm font-bold uppercase tracking-[.2em] text-amber-300">{text('Trưởng thành qua các thời kỳ', 'Growing through the years')}</span><div className="mt-7 space-y-5 text-base leading-8 text-white/90">{historyMiddle.map((text, i) => <p key={i} dangerouslySetInnerHTML={{ __html: text }} />)}</div></div>
        </div>
      </section>
      {historyEnd.length > 0 && <section className="mx-auto max-w-5xl space-y-5 px-4 py-16 text-base leading-8 text-slate-600 sm:px-6">{historyEnd.map((text, i) => <p key={i} dangerouslySetInnerHTML={{ __html: text }} />)}</section>}
      <div className="relative h-64 sm:h-96"><Image src={HERO_IMAGE} alt={text('Khuôn viên Trường Đại học Thủy lợi', 'Thuyloi University campus')} fill sizes="100vw" className="object-cover" /></div>
      <section aria-label={text('Trường Đại học Thủy lợi qua những con số', 'Thuyloi University in numbers')} className="mx-auto grid max-w-7xl grid-cols-2 gap-y-10 px-4 py-16 sm:grid-cols-3 sm:px-6 lg:grid-cols-5 lg:px-8">{figures.map(([value, label]) => <div key={label} className="border-r border-slate-200 px-4 text-center last:border-0"><div className="font-heading text-3xl font-black text-[#0118d8] sm:text-4xl">{value}</div><div className="mt-3 text-sm font-semibold leading-6 text-slate-700">{label}</div></div>)}</section>
      <section className="bg-slate-50 px-4 py-16 sm:px-6 sm:py-24"><div className="mx-auto max-w-5xl text-center"><span className="text-sm font-bold uppercase tracking-[.2em] text-[#0118d8]">{text('Đào tạo và nghiên cứu', 'Education and research')}</span><h2 className="mt-4 font-heading text-3xl font-extrabold text-[#10296b] sm:text-4xl">{text('Đại học Thủy lợi hiện tại', 'Thuyloi University today')}</h2>{present && <div className="mt-7 text-lg leading-9 text-slate-600" dangerouslySetInnerHTML={{ __html: present }} />}</div></section>
      {awards.length > 0 && <section className="mx-auto max-w-5xl px-4 py-16 sm:px-6 sm:py-24"><div className="mb-10 text-center"><span className="text-sm font-bold uppercase tracking-[.2em] text-[#0118d8]">{text('Truyền thống và thành tựu', 'Tradition and achievements')}</span><h2 className="mt-4 font-heading text-3xl font-extrabold text-[#10296b] sm:text-4xl">{text('Danh hiệu – Khen thưởng', 'Honors and Prestigious Awards')}</h2></div><div className="columns-1 gap-10 space-y-3 text-base leading-8 text-slate-700 md:columns-2">{awards.map((text, i) => <p key={i} className="break-inside-avoid" dangerouslySetInnerHTML={{ __html: text }} />)}</div></section>}
    </div>
  );
}
