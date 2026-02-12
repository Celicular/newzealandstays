/**
 * Comprehensive country-currency mapping data
 * Includes all countries and currency information with helper functions
 */

// Country-Currency mapping data
export const COUNTRY_CURRENCY_DATA = [
  // North America
  { country: "United States", code: "US", currency: "USD", symbol: "$" },
  { country: "Canada", code: "CA", currency: "CAD", symbol: "C$" },
  { country: "Mexico", code: "MX", currency: "MXN", symbol: "$" },

  // Central America & Caribbean
  { country: "Belize", code: "BZ", currency: "BZD", symbol: "BZ$" },
  { country: "Costa Rica", code: "CR", currency: "CRC", symbol: "₡" },
  { country: "El Salvador", code: "SV", currency: "SVC", symbol: "$" },
  { country: "Guatemala", code: "GT", currency: "GTQ", symbol: "Q" },
  { country: "Honduras", code: "HN", currency: "HNL", symbol: "L" },
  { country: "Nicaragua", code: "NI", currency: "NIO", symbol: "C$" },
  { country: "Panama", code: "PA", currency: "PAB", symbol: "B/." },
  { country: "Antigua and Barbuda", code: "AG", currency: "XCD", symbol: "$" },
  { country: "Bahamas", code: "BS", currency: "BSD", symbol: "B$" },
  { country: "Barbados", code: "BB", currency: "BBD", symbol: "Bds$" },
  { country: "Cuba", code: "CU", currency: "CUP", symbol: "₱" },
  { country: "Dominica", code: "DM", currency: "XCD", symbol: "$" },
  { country: "Dominican Republic", code: "DO", currency: "DOP", symbol: "RD$" },
  { country: "Grenada", code: "GD", currency: "XCD", symbol: "$" },
  { country: "Haiti", code: "HT", currency: "HTG", symbol: "G" },
  { country: "Jamaica", code: "JM", currency: "JMD", symbol: "J$" },
  {
    country: "Saint Kitts and Nevis",
    code: "KN",
    currency: "XCD",
    symbol: "$",
  },
  { country: "Saint Lucia", code: "LC", currency: "XCD", symbol: "$" },
  {
    country: "Saint Vincent and the Grenadines",
    code: "VC",
    currency: "XCD",
    symbol: "$",
  },
  {
    country: "Trinidad and Tobago",
    code: "TT",
    currency: "TTD",
    symbol: "TT$",
  },

  // South America
  { country: "Argentina", code: "AR", currency: "ARS", symbol: "$" },
  { country: "Bolivia", code: "BO", currency: "BOB", symbol: "Bs." },
  { country: "Brazil", code: "BR", currency: "BRL", symbol: "R$" },
  { country: "Chile", code: "CL", currency: "CLP", symbol: "$" },
  { country: "Colombia", code: "CO", currency: "COP", symbol: "$" },
  { country: "Ecuador", code: "EC", currency: "USD", symbol: "$" },
  { country: "Guyana", code: "GY", currency: "GYD", symbol: "$" },
  { country: "Paraguay", code: "PY", currency: "PYG", symbol: "₲" },
  { country: "Peru", code: "PE", currency: "PEN", symbol: "S/" },
  { country: "Suriname", code: "SR", currency: "SRD", symbol: "$" },
  { country: "Uruguay", code: "UY", currency: "UYU", symbol: "$U" },
  { country: "Venezuela", code: "VE", currency: "VES", symbol: "Bs." },

  // Europe - Western
  { country: "Austria", code: "AT", currency: "EUR", symbol: "€" },
  { country: "Belgium", code: "BE", currency: "EUR", symbol: "€" },
  { country: "Cyprus", code: "CY", currency: "EUR", symbol: "€" },
  { country: "Estonia", code: "EE", currency: "EUR", symbol: "€" },
  { country: "Finland", code: "FI", currency: "EUR", symbol: "€" },
  { country: "France", code: "FR", currency: "EUR", symbol: "€" },
  { country: "Germany", code: "DE", currency: "EUR", symbol: "€" },
  { country: "Greece", code: "GR", currency: "EUR", symbol: "€" },
  { country: "Ireland", code: "IE", currency: "EUR", symbol: "€" },
  { country: "Italy", code: "IT", currency: "EUR", symbol: "€" },
  { country: "Latvia", code: "LV", currency: "EUR", symbol: "€" },
  { country: "Lithuania", code: "LT", currency: "EUR", symbol: "€" },
  { country: "Luxembourg", code: "LU", currency: "EUR", symbol: "€" },
  { country: "Malta", code: "MT", currency: "EUR", symbol: "€" },
  { country: "Netherlands", code: "NL", currency: "EUR", symbol: "€" },
  { country: "Portugal", code: "PT", currency: "EUR", symbol: "€" },
  { country: "Slovakia", code: "SK", currency: "EUR", symbol: "€" },
  { country: "Slovenia", code: "SI", currency: "EUR", symbol: "€" },
  { country: "Spain", code: "ES", currency: "EUR", symbol: "€" },
  { country: "United Kingdom", code: "GB", currency: "GBP", symbol: "£" },
  { country: "Iceland", code: "IS", currency: "ISK", symbol: "kr" },
  { country: "Denmark", code: "DK", currency: "DKK", symbol: "kr" },
  { country: "Norway", code: "NO", currency: "NOK", symbol: "kr" },
  { country: "Sweden", code: "SE", currency: "SEK", symbol: "kr" },
  { country: "Switzerland", code: "CH", currency: "CHF", symbol: "CHF" },

  // Europe - Eastern & Central
  { country: "Albania", code: "AL", currency: "ALL", symbol: "L" },
  { country: "Belarus", code: "BY", currency: "BYN", symbol: "Br" },
  {
    country: "Bosnia and Herzegovina",
    code: "BA",
    currency: "BAM",
    symbol: "KM",
  },
  { country: "Bulgaria", code: "BG", currency: "BGN", symbol: "лв" },
  { country: "Croatia", code: "HR", currency: "EUR", symbol: "€" },
  { country: "Czech Republic", code: "CZ", currency: "CZK", symbol: "Kč" },
  { country: "Hungary", code: "HU", currency: "HUF", symbol: "Ft" },
  { country: "Kosovo", code: "XK", currency: "EUR", symbol: "€" },
  { country: "Moldova", code: "MD", currency: "MDL", symbol: "L" },
  { country: "Montenegro", code: "ME", currency: "EUR", symbol: "€" },
  { country: "North Macedonia", code: "MK", currency: "MKD", symbol: "ден" },
  { country: "Poland", code: "PL", currency: "PLN", symbol: "zł" },
  { country: "Romania", code: "RO", currency: "RON", symbol: "lei" },
  { country: "Russia", code: "RU", currency: "RUB", symbol: "₽" },
  { country: "Serbia", code: "RS", currency: "RSD", symbol: "дин" },
  { country: "Ukraine", code: "UA", currency: "UAH", symbol: "₴" },

  // Asia - East
  { country: "China", code: "CN", currency: "CNY", symbol: "¥" },
  { country: "Hong Kong", code: "HK", currency: "HKD", symbol: "HK$" },
  { country: "Japan", code: "JP", currency: "JPY", symbol: "¥" },
  { country: "Mongolia", code: "MN", currency: "MNT", symbol: "₮" },
  { country: "North Korea", code: "KP", currency: "KPW", symbol: "₩" },
  { country: "South Korea", code: "KR", currency: "KRW", symbol: "₩" },
  { country: "Taiwan", code: "TW", currency: "TWD", symbol: "NT$" },
  { country: "Macau", code: "MO", currency: "MOP", symbol: "P" },

  // Asia - Southeast
  { country: "Brunei", code: "BN", currency: "BND", symbol: "B$" },
  { country: "Cambodia", code: "KH", currency: "KHR", symbol: "៛" },
  { country: "Indonesia", code: "ID", currency: "IDR", symbol: "Rp" },
  { country: "Laos", code: "LA", currency: "LAK", symbol: "₭" },
  { country: "Malaysia", code: "MY", currency: "MYR", symbol: "RM" },
  { country: "Myanmar", code: "MM", currency: "MMK", symbol: "K" },
  { country: "Philippines", code: "PH", currency: "PHP", symbol: "₱" },
  { country: "Singapore", code: "SG", currency: "SGD", symbol: "S$" },
  { country: "Thailand", code: "TH", currency: "THB", symbol: "฿" },
  { country: "Timor-Leste", code: "TL", currency: "USD", symbol: "$" },
  { country: "Vietnam", code: "VN", currency: "VND", symbol: "₫" },

  // Asia - South
  { country: "Afghanistan", code: "AF", currency: "AFN", symbol: "؋" },
  { country: "Bangladesh", code: "BD", currency: "BDT", symbol: "৳" },
  { country: "Bhutan", code: "BT", currency: "BTN", symbol: "Nu." },
  { country: "India", code: "IN", currency: "INR", symbol: "₹" },
  { country: "Iran", code: "IR", currency: "IRR", symbol: "﷼" },
  { country: "Maldives", code: "MV", currency: "MVR", symbol: "Rf" },
  { country: "Nepal", code: "NP", currency: "NPR", symbol: "₨" },
  { country: "Pakistan", code: "PK", currency: "PKR", symbol: "₨" },
  { country: "Sri Lanka", code: "LK", currency: "LKR", symbol: "Rs" },

  // Asia - Central
  { country: "Kazakhstan", code: "KZ", currency: "KZT", symbol: "₸" },
  { country: "Kyrgyzstan", code: "KG", currency: "KGS", symbol: "с" },
  { country: "Tajikistan", code: "TJ", currency: "TJS", symbol: "ЅМ" },
  { country: "Turkmenistan", code: "TM", currency: "TMT", symbol: "m" },
  { country: "Uzbekistan", code: "UZ", currency: "UZS", symbol: "so'm" },

  // Asia - West (Middle East)
  { country: "Armenia", code: "AM", currency: "AMD", symbol: "֏" },
  { country: "Azerbaijan", code: "AZ", currency: "AZN", symbol: "₼" },
  { country: "Bahrain", code: "BH", currency: "BHD", symbol: ".د.ب" },
  { country: "Georgia", code: "GE", currency: "GEL", symbol: "₾" },
  { country: "Iraq", code: "IQ", currency: "IQD", symbol: "ع.د" },
  { country: "Israel", code: "IL", currency: "ILS", symbol: "₪" },
  { country: "Jordan", code: "JO", currency: "JOD", symbol: "د.ا" },
  { country: "Kuwait", code: "KW", currency: "KWD", symbol: "د.ك" },
  { country: "Lebanon", code: "LB", currency: "LBP", symbol: "ل.ل" },
  { country: "Oman", code: "OM", currency: "OMR", symbol: "ر.ع." },
  { country: "Qatar", code: "QA", currency: "QAR", symbol: "ر.ق" },
  { country: "Saudi Arabia", code: "SA", currency: "SAR", symbol: "ر.س" },
  { country: "Syria", code: "SY", currency: "SYP", symbol: "ل.س" },
  { country: "Turkey", code: "TR", currency: "TRY", symbol: "₺" },
  {
    country: "United Arab Emirates",
    code: "AE",
    currency: "AED",
    symbol: "د.إ",
  },
  { country: "Yemen", code: "YE", currency: "YER", symbol: "﷼" },
  { country: "Palestine", code: "PS", currency: "ILS", symbol: "₪" },

  // Africa - North
  { country: "Algeria", code: "DZ", currency: "DZD", symbol: "د.ج" },
  { country: "Egypt", code: "EG", currency: "EGP", symbol: "ج.م" },
  { country: "Libya", code: "LY", currency: "LYD", symbol: "ل.د" },
  { country: "Morocco", code: "MA", currency: "MAD", symbol: "د.م." },
  { country: "Tunisia", code: "TN", currency: "TND", symbol: "د.ت" },

  // Africa - West
  { country: "Benin", code: "BJ", currency: "XOF", symbol: "Fr" },
  { country: "Burkina Faso", code: "BF", currency: "XOF", symbol: "Fr" },
  { country: "Cape Verde", code: "CV", currency: "CVE", symbol: "$" },
  { country: "Côte d'Ivoire", code: "CI", currency: "XOF", symbol: "Fr" },
  { country: "Gambia", code: "GM", currency: "GMD", symbol: "D" },
  { country: "Ghana", code: "GH", currency: "GHS", symbol: "₵" },
  { country: "Guinea", code: "GN", currency: "GNF", symbol: "Fr" },
  { country: "Guinea-Bissau", code: "GW", currency: "XOF", symbol: "Fr" },
  { country: "Liberia", code: "LR", currency: "LRD", symbol: "L$" },
  { country: "Mali", code: "ML", currency: "XOF", symbol: "Fr" },
  { country: "Mauritania", code: "MR", currency: "MRU", symbol: "UM" },
  { country: "Niger", code: "NE", currency: "XOF", symbol: "Fr" },
  { country: "Nigeria", code: "NG", currency: "NGN", symbol: "₦" },
  { country: "Senegal", code: "SN", currency: "XOF", symbol: "Fr" },
  { country: "Sierra Leone", code: "SL", currency: "SLL", symbol: "Le" },
  { country: "Togo", code: "TG", currency: "XOF", symbol: "Fr" },

  // Africa - Central
  { country: "Angola", code: "AO", currency: "AOA", symbol: "Kz" },
  { country: "Cameroon", code: "CM", currency: "XAF", symbol: "Fr" },
  {
    country: "Central African Republic",
    code: "CF",
    currency: "XAF",
    symbol: "Fr",
  },
  { country: "Chad", code: "TD", currency: "XAF", symbol: "Fr" },
  { country: "Congo", code: "CG", currency: "XAF", symbol: "Fr" },
  {
    country: "Democratic Republic of the Congo",
    code: "CD",
    currency: "CDF",
    symbol: "Fr",
  },
  { country: "Equatorial Guinea", code: "GQ", currency: "XAF", symbol: "Fr" },
  { country: "Gabon", code: "GA", currency: "XAF", symbol: "Fr" },
  {
    country: "São Tomé and Príncipe",
    code: "ST",
    currency: "STN",
    symbol: "Db",
  },

  // Africa - East
  { country: "Burundi", code: "BI", currency: "BIF", symbol: "Fr" },
  { country: "Comoros", code: "KM", currency: "KMF", symbol: "Fr" },
  { country: "Djibouti", code: "DJ", currency: "DJF", symbol: "Fdj" },
  { country: "Eritrea", code: "ER", currency: "ERN", symbol: "Nfk" },
  { country: "Ethiopia", code: "ET", currency: "ETB", symbol: "Br" },
  { country: "Kenya", code: "KE", currency: "KES", symbol: "Sh" },
  { country: "Madagascar", code: "MG", currency: "MGA", symbol: "Ar" },
  { country: "Malawi", code: "MW", currency: "MWK", symbol: "MK" },
  { country: "Mozambique", code: "MZ", currency: "MZN", symbol: "MT" },
  { country: "Rwanda", code: "RW", currency: "RWF", symbol: "Fr" },
  { country: "Seychelles", code: "SC", currency: "SCR", symbol: "₨" },
  { country: "Somalia", code: "SO", currency: "SOS", symbol: "Sh" },
  { country: "South Sudan", code: "SS", currency: "SSP", symbol: "£" },
  { country: "Tanzania", code: "TZ", currency: "TZS", symbol: "Sh" },
  { country: "Uganda", code: "UG", currency: "UGX", symbol: "Sh" },
  { country: "Zambia", code: "ZM", currency: "ZMW", symbol: "ZK" },
  { country: "Zimbabwe", code: "ZW", currency: "ZWL", symbol: "$" },

  // Africa - South
  { country: "Botswana", code: "BW", currency: "BWP", symbol: "P" },
  { country: "Eswatini", code: "SZ", currency: "SZL", symbol: "E" },
  { country: "Lesotho", code: "LS", currency: "LSL", symbol: "L" },
  { country: "Namibia", code: "NA", currency: "NAD", symbol: "$" },
  { country: "South Africa", code: "ZA", currency: "ZAR", symbol: "R" },

  // Oceania
  { country: "Australia", code: "AU", currency: "AUD", symbol: "A$" },
  { country: "Fiji", code: "FJ", currency: "FJD", symbol: "FJ$" },
  { country: "Kiribati", code: "KI", currency: "AUD", symbol: "A$" },
  { country: "Marshall Islands", code: "MH", currency: "USD", symbol: "$" },
  { country: "Micronesia", code: "FM", currency: "USD", symbol: "$" },
  { country: "Nauru", code: "NR", currency: "AUD", symbol: "A$" },
  { country: "New Zealand", code: "NZ", currency: "NZD", symbol: "NZ$" },
  { country: "Palau", code: "PW", currency: "USD", symbol: "$" },
  { country: "Papua New Guinea", code: "PG", currency: "PGK", symbol: "K" },
  { country: "Samoa", code: "WS", currency: "WST", symbol: "T" },
  { country: "Solomon Islands", code: "SB", currency: "SBD", symbol: "Si$" },
  { country: "Tonga", code: "TO", currency: "TOP", symbol: "T$" },
  { country: "Tuvalu", code: "TV", currency: "AUD", symbol: "A$" },
  { country: "Vanuatu", code: "VU", currency: "VUV", symbol: "Vt" },
];

// Unique countries array (as objects with full data)
export const UNIQUE_COUNTRIES = (() => {
  const seen = new Set();
  return COUNTRY_CURRENCY_DATA.filter((item) => {
    if (seen.has(item.country)) return false;
    seen.add(item.country);
    return true;
  }).sort((a, b) => a.country.localeCompare(b.country));
})();

// All unique currencies sorted (as objects with full data)
export const ALL_CURRENCIES = (() => {
  const seen = new Set();
  return COUNTRY_CURRENCY_DATA.filter((item) => {
    if (seen.has(item.currency)) return false;
    seen.add(item.currency);
    return true;
  }).sort((a, b) => a.currency.localeCompare(b.currency));
})();

// Currency symbols mapping
export const CURRENCY_SYMBOLS = (() => {
  const symbols = {};
  ALL_CURRENCIES.forEach(item => {
    symbols[item.currency] = item.symbol;
  });
  return symbols;
})();

// Exchange rates (USD base, can be updated from API)
export const EXCHANGE_RATES = {
  USD: 1,
  EUR: 0.92,
  GBP: 0.79,
  JPY: 149.5,
  AUD: 1.53,
  CAD: 1.36,
  CHF: 0.88,
  CNY: 7.24,
  SEK: 10.5,
  NZD: 1.67,
  INR: 83.12,
  MXN: 17.05,
  SGD: 1.35,
  HKD: 7.81,
  NOK: 10.51,
  KRW: 1319.5,
  TRY: 31.5,
  RUB: 97.5,
  BRL: 4.97,
  ZAR: 18.42,
};

/**
 * Get all currencies used by a specific country
 * @param {string} countryName - The country name
 * @returns {Array} Array of currency objects for that country
 */
export const getCurrenciesByCountry = (countryName) => {
  return COUNTRY_CURRENCY_DATA.filter(
    (item) => item.country.toLowerCase() === countryName.toLowerCase(),
  );
};

/**
 * Get all countries that use a specific currency
 * @param {string} currencyCode - The currency code (e.g., 'USD', 'EUR')
 * @returns {Array} Array of country names using that currency
 */
export const getCountriesByCurrency = (currencyCode) => {
  const countries = COUNTRY_CURRENCY_DATA.filter(
    (item) => item.currency === currencyCode.toUpperCase(),
  );
  return [...new Set(countries.map((item) => item.country))];
};

/**
 * Get the currency symbol for a specific currency code
 * @param {string} currencyCode - The currency code (e.g., 'USD', 'EUR')
 * @returns {string} The currency symbol
 */
export const getCurrencySymbol = (currencyCode) => {
  const entry = COUNTRY_CURRENCY_DATA.find(
    (item) => item.currency === currencyCode.toUpperCase(),
  );
  return entry ? entry.symbol : currencyCode;
};

/**
 * Get exchange rates from exchangerate-api.com with 24-hour caching
 * @param {string} baseCurrency - The base currency code (default: 'USD')
 * @returns {Promise<Object>} Exchange rates object
 */
export const getExchangeRates = async (baseCurrency = "USD") => {
  const cacheKey = `exchange_rates_${baseCurrency.toUpperCase()}`;
  const cacheTimestampKey = `${cacheKey}_timestamp`;
  const CACHE_DURATION = 24 * 60 * 60 * 1000; // 24 hours in milliseconds

  // Check if cached data exists and is still valid
  const cachedData = localStorage.getItem(cacheKey);
  const cacheTimestamp = localStorage.getItem(cacheTimestampKey);
  const now = Date.now();

  if (cachedData && cacheTimestamp) {
    const timeDiff = now - parseInt(cacheTimestamp);
    if (timeDiff < CACHE_DURATION) {
      return JSON.parse(cachedData);
    }
  }

  try {
    const response = await fetch(
      `https://api.exchangerate-api.com/v4/latest/${baseCurrency.toUpperCase()}`,
    );

    if (!response.ok) {
      throw new Error(`API Error: ${response.statusText}`);
    }

    const data = await response.json();

    // Cache the data with timestamp
    localStorage.setItem(cacheKey, JSON.stringify(data));
    localStorage.setItem(cacheTimestampKey, now.toString());

    return data;
  } catch (error) {
    console.error("Error fetching exchange rates:", error);

    // Return cached data if available, even if expired
    if (cachedData) {
      console.warn("Returning cached exchange rates (may be outdated)");
      return JSON.parse(cachedData);
    }

    throw error;
  }
};

/**
 * Get the exchange rate between two currencies
 * @param {string} fromCurrency - Source currency code
 * @param {string} toCurrency - Target currency code
 * @returns {Promise<number>} Exchange rate
 */
export const getCurrencyRate = async (
  fromCurrency = "USD",
  toCurrency = "EUR",
) => {
  try {
    const rates = await getExchangeRates(fromCurrency);
    return rates.rates[toCurrency.toUpperCase()] || null;
  } catch (error) {
    console.error(
      `Error getting rate from ${fromCurrency} to ${toCurrency}:`,
      error,
    );
    return null;
  }
};

/**
 * Convert a price from one currency to another
 * @param {number} amount - The amount to convert
 * @param {string} fromCurrency - Source currency code
 * @param {string} toCurrency - Target currency code
 * @returns {Promise<number>} Converted amount
 */
export const convertPrice = async (
  amount,
  fromCurrency = "USD",
  toCurrency = "EUR",
) => {
  try {
    if (fromCurrency === toCurrency) {
      return amount;
    }

    const rate = await getCurrencyRate(fromCurrency, toCurrency);

    if (rate === null) {
      throw new Error(
        `Unable to fetch exchange rate for ${fromCurrency}/${toCurrency}`,
      );
    }

    return parseFloat((amount * rate).toFixed(2));
  } catch (error) {
    console.error(
      `Error converting ${amount} ${fromCurrency} to ${toCurrency}:`,
      error,
    );
    return null;
  }
};

/**
 * Get country code by country name
 * @param {string} countryName - The country name
 * @returns {string|null} 2-letter country code or null if not found
 */
export const getCountryCode = (countryName) => {
  const entry = COUNTRY_CURRENCY_DATA.find(
    (item) => item.country.toLowerCase() === countryName.toLowerCase(),
  );
  return entry ? entry.code : null;
};

/**
 * Get currency code by country name
 * @param {string} countryName - The country name
 * @returns {string|null} Currency code or null if not found
 */
export const getCurrencyByCountry = (countryName) => {
  const entry = COUNTRY_CURRENCY_DATA.find(
    (item) => item.country.toLowerCase() === countryName.toLowerCase(),
  );
  return entry ? entry.currency : null;
};

/**
 * Get country name by country code
 * @param {string} countryCode - 2-letter country code
 * @returns {string|null} Country name or null if not found
 */
export const getCountryByCode = (countryCode) => {
  const entry = COUNTRY_CURRENCY_DATA.find(
    (item) => item.code.toUpperCase() === countryCode.toUpperCase(),
  );
  return entry ? entry.country : null;
};

export default {
  COUNTRY_CURRENCY_DATA,
  UNIQUE_COUNTRIES,
  ALL_CURRENCIES,
  CURRENCY_SYMBOLS,
  EXCHANGE_RATES,
  getCurrenciesByCountry,
  getCountriesByCurrency,
  getCurrencySymbol,
  getExchangeRates,
  getCurrencyRate,
  convertPrice,
  getCountryCode,
  getCurrencyByCountry,
  getCountryByCode,
};
