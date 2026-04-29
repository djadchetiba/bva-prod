export function useCountryFlag() {
  const countryMap = {
    // Europe
    'france': 'FR',
    'espagne': 'ES', 'spain': 'ES',
    'italie': 'IT', 'italy': 'IT',
    'allemagne': 'DE', 'germany': 'DE',
    'royaume-uni': 'GB', 'uk': 'GB', 'united kingdom': 'GB', 'angleterre': 'GB', 'england': 'GB',
    'suisse': 'CH', 'switzerland': 'CH',
    'belgique': 'BE', 'belgium': 'BE',
    'pays-bas': 'NL', 'netherlands': 'NL', 'hollande': 'NL',
    'portugal': 'PT',
    'grece': 'GR', 'grèce': 'GR', 'greece': 'GR',
    'turquie': 'TR', 'turkey': 'TR',
    'russie': 'RU', 'russia': 'RU',
    
    // North America
    'canada': 'CA',
    'etats-unis': 'US', 'états-unis': 'US', 'usa': 'US', 'us': 'US', 'united states': 'US', 'amerique': 'US', 'amérique': 'US',

    // Middle East / Asia
    'emirats': 'AE', 'émirats': 'AE', 'uae': 'AE', 'dubai': 'AE', 'dubaï': 'AE',
    'arabie': 'SA', 'saudi': 'SA',
    'qatar': 'QA',
    'chine': 'CN', 'china': 'CN',
    'japon': 'JP', 'japan': 'JP',
    'inde': 'IN', 'india': 'IN',
    
    // Africa
    'algerie': 'DZ', 'algérie': 'DZ', 'algeria': 'DZ',
    'maroc': 'MA', 'morocco': 'MA',
    'tunisie': 'TN', 'tunisia': 'TN',
    'egypte': 'EG', 'égypte': 'EG', 'egypt': 'EG',
  }

  function isoToEmoji(code) {
    if (!code) return ''
    return code
      .toUpperCase()
      .split('')
      .map(char => String.fromCodePoint(127397 + char.charCodeAt(0)))
      .join('')
  }

  const getCountryFlag = (serviceName) => {
    if (!serviceName) return ''
    
    const normalizedName = serviceName.toLowerCase()
    
    for (const [country, code] of Object.entries(countryMap)) {
      if (normalizedName.includes(country)) {
        return isoToEmoji(code)
      }
    }
    
    return ''
  }

  const formatServiceNameWithFlag = (serviceName) => {
    if (!serviceName) return ''
    const flag = getCountryFlag(serviceName)
    return flag ? `${flag} ${serviceName}` : serviceName
  }

  return {
    getCountryFlag,
    formatServiceNameWithFlag,
    isoToEmoji
  }
}
