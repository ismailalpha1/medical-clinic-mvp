import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'

export default function PrivacyPolicy() {
  const { t } = useTranslation()
  const sections = t('privacy.sections', { returnObjects: true })

  return (
    <section className="section container page-intro privacy-page">
      <header className="privacy-heading">
        <span className="eyebrow">{t('privacy.eyebrow')}</span>
        <h1>{t('privacy.title')}</h1>
        <p>{t('privacy.intro')}</p>
      </header>

      <aside className="privacy-notice">
        <p>{t('privacy.controllerNotice')}</p>
      </aside>

      <div className="privacy-sections">
        {Array.isArray(sections) && sections.map(section => (
          <section key={section.title}>
            <h2>{section.title}</h2>
            {section.paragraphs?.map(paragraph => <p key={paragraph}>{paragraph}</p>)}
            {section.bullets?.length > 0 && (
              <ul>
                {section.bullets.map(item => <li key={item}>{item}</li>)}
              </ul>
            )}
          </section>
        ))}
      </div>

      <div className="privacy-contact">
        <h2>{t('privacy.contactTitle')}</h2>
        <p>{t('privacy.contactText')}</p>
        <Link className="button" to="/contact">{t('privacy.contactButton')}</Link>
      </div>
    </section>
  )
}
