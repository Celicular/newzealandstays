import { createContext, useContext, useState, useEffect } from "react";
import { getCurrencyByCountry, CURRENCY_SYMBOLS, EXCHANGE_RATES } from "../utils/currencyData";

const CurrencyContext = createContext();

export function CurrencyProvider({ children }) {
  const [country, setCountry] = useState(() => {
    const saved = localStorage.getItem("selectedCountry");
    return saved || "New Zealand";
  });

  const [currency, setCurrency] = useState(() => {
    const saved = localStorage.getItem("selectedCurrency");
    return saved || "NZD";
  });

  // Function to handle country change and auto-select currency
  const handleCountryChange = (newCountry) => {
    setCountry(newCountry);
    const currencyForCountry = getCurrencyByCountry(newCountry);
    if (currencyForCountry) {
      setCurrency(currencyForCountry);
    }
  };

  // Get currency symbol
  const symbol = CURRENCY_SYMBOLS[currency] || "$";

  // Convert price from base currency (USD) to selected currency
  const convertPrice = (priceInUSD) => {
    const rate = EXCHANGE_RATES[currency] || 1;
    return priceInUSD * rate;
  };

  // Save to localStorage whenever they change
  useEffect(() => {
    localStorage.setItem("selectedCountry", country);
  }, [country]);

  useEffect(() => {
    localStorage.setItem("selectedCurrency", currency);
  }, [currency]);

  return (
    <CurrencyContext.Provider
      value={{
        country,
        setCountry: handleCountryChange,
        currency,
        setCurrency,
        symbol,
        convertPrice,
      }}
    >
      {children}
    </CurrencyContext.Provider>
  );
}

export function useCurrency() {
  const context = useContext(CurrencyContext);
  if (!context) {
    throw new Error("useCurrency must be used within a CurrencyProvider");
  }
  return context;
}
