import AboutPage, { getAboutMetadata } from '@/components/gioi-thieu/AboutPage';

export const generateMetadata = () => getAboutMetadata('vi');

export default function Page() {
  return <AboutPage locale="vi" />;
}
