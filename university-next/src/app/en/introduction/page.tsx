import AboutPage, { getAboutMetadata } from '@/components/gioi-thieu/AboutPage';

export const generateMetadata = () => getAboutMetadata('en');

export default function Page() {
  return <AboutPage locale="en" />;
}
