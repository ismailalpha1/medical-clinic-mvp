import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'

export default function NotFound() {
  const { t } = useTranslation()

  return (
    <section className="not-found-page" aria-labelledby="not-found-title">
      <div className="container not-found-layout">
        <div className="not-found-art" aria-hidden="true">
          <span className="not-found-orbit not-found-orbit-outer" />
          <span className="not-found-orbit not-found-orbit-inner" />
          <span className="not-found-spark not-found-spark-one">✦</span>
          <span className="not-found-spark not-found-spark-two">✧</span>
          <span className="not-found-number">404</span>
          <span className="not-found-lens">
            <svg viewBox="0 0 48 48" fill="none">
              <circle cx="20" cy="20" r="12" />
              <path d="m29 29 10 10M15 20h10M20 15v10" />
            </svg>
          </span>
        </div>

        <div className="not-found-copy">
          <span className="eyebrow">{t('notFound.eyebrow')}</span>
          <h1 id="not-found-title">{t('notFound.title')}</h1>
          <p>{t('notFound.message')}</p>
          <div className="not-found-actions">
            <Link className="button" to="/">{t('notFound.returnHome')}</Link>
            <Link className="text-link" to="/register-clinic-wizzard">{t('notFound.register')}</Link>
          </div>
          <div className="not-found-help">
            <span>{t('notFound.explore')}</span>
            <div className="not-found-links">
              <Link to="/services">{t('nav.services')} <span aria-hidden="true">→</span></Link>
              <Link to="/about">{t('nav.about')} <span aria-hidden="true">→</span></Link>
              <Link to="/contact">{t('nav.contact')} <span aria-hidden="true">→</span></Link>
              <Link to="/privacy-policy">{t('footer.privacyPolicy')} <span aria-hidden="true">→</span></Link>
            </div>
          </div>
        </div>
      </div>
    </section>
  )
}
