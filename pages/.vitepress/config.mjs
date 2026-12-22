const repository = 'https://github.com/sw-wordpress/sw-maps';

export default {
  title: 'SW Maps',
  description: 'Benutzerhandbuch für interaktive Karten in WordPress',
  lang: 'de-DE',
  base: '/sw-maps/',
  rewrites: { 'README.md': 'index.md' },
  themeConfig: {
    nav: [
      { text: 'Handbuch', link: '/getting-started' },
      { text: 'Changelog', link: '/Changelog' },
    ],
    sidebar: [{
      text: 'Benutzerhandbuch',
      items: [
        { text: 'Überblick', link: '/' },
        { text: 'Erste Schritte', link: '/getting-started' },
        { text: 'Karteneditor', link: '/editor' },
        { text: 'Importformate', link: '/import-formats' },
        { text: 'Migration', link: '/migration' },
        { text: 'Anbieter und Datenschutz', link: '/providers-and-privacy' },
        { text: 'Fehlerbehebung', link: '/troubleshooting' },
        { text: 'Für Entwickler', link: '/developers' },
        { text: 'Changelog', link: '/Changelog' },
      ],
    }],
    search: {
      provider: 'local',
      options: {
        translations: {
          button: { buttonText: 'Suchen', buttonAriaLabel: 'Handbuch durchsuchen' },
          modal: {
            displayDetails: 'Details anzeigen',
            resetButtonTitle: 'Suche zurücksetzen',
            backButtonTitle: 'Suche schließen',
            noResultsText: 'Keine Ergebnisse für',
            footer: { selectText: 'Auswählen', navigateText: 'Navigieren', closeText: 'Schließen' },
          },
        },
      },
    },
    notFound: {
      title: 'SEITE NICHT GEFUNDEN',
      quote: 'Diese Seite ist nicht vorhanden. Die Startseite führt zu den Anleitungen.',
      linkLabel: 'Zur Startseite',
      linkText: 'Zur Startseite',
    },
    socialLinks: [{ icon: 'github', link: repository }],
    editLink: {
      pattern: `${repository}/edit/main/pages/:path`,
      text: 'Diese Seite auf GitHub bearbeiten',
    },
    outline: { level: [2, 3], label: 'Auf dieser Seite' },
    docFooter: { prev: 'Zurück', next: 'Weiter' },
    sidebarMenuLabel: 'Menü',
    returnToTopLabel: 'Nach oben',
    darkModeSwitchLabel: 'Darstellung',
    footer: {
      message: 'Open source by Stefan Warnat – free to use, free to change, better together.',
    },
  },
};
