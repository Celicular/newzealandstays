import { useState, useEffect, useRef } from "react";
import { motion, AnimatePresence } from "framer-motion";
import { Globe, X, Search } from "lucide-react";
import {
  UNIQUE_COUNTRIES,
  ALL_CURRENCIES,
  getCurrencyByCountry,
} from "../../utils/currencyData";
import { useCurrency } from "../../context/CurrencyContext";

export default function CurrencyModal({ isOpen, onClose }) {
  const { country, setCountry, currency, setCurrency } = useCurrency();
  const [tempCountry, setTempCountry] = useState(country);
  const [tempCurrency, setTempCurrency] = useState(currency);
  const [countrySearch, setCountrySearch] = useState("");
  const [currencySearch, setCurrencySearch] = useState("");
  const countryInputRef = useRef(null);
  const currencyInputRef = useRef(null);

  // Focus search on modal open
  useEffect(() => {
    if (isOpen) {
      setTimeout(() => countryInputRef.current?.focus(), 100);
    }
  }, [isOpen]);

  // Handle country change - auto-select currency for that country
  const handleCountryChange = (newCountry) => {
    setTempCountry(newCountry);
    const currencyForCountry = getCurrencyByCountry(newCountry);
    if (currencyForCountry) {
      setTempCurrency(currencyForCountry);
    }
    setCountrySearch("");
  };

  // Handle currency change
  const handleCurrencyChange = (newCurrency) => {
    setTempCurrency(newCurrency);
    setCurrencySearch("");
  };

  // Apply changes and close
  const handleApply = () => {
    setCountry(tempCountry);
    setCurrency(tempCurrency);
    onClose();
  };

  // Filter countries
  const filteredCountries = UNIQUE_COUNTRIES.filter((item) =>
    item.country.toLowerCase().includes(countrySearch.toLowerCase()),
  ).sort((a, b) => {
    if (a.country === tempCountry) return -1;
    if (b.country === tempCountry) return 1;
    return 0;
  });

  // Filter currencies
  const filteredCurrencies = ALL_CURRENCIES.filter(
    (item) =>
      item.currency.toLowerCase().includes(currencySearch.toLowerCase()) ||
      item.symbol.toLowerCase().includes(currencySearch.toLowerCase()),
  ).sort((a, b) => {
    if (a.currency === tempCurrency) return -1;
    if (b.currency === tempCurrency) return 1;
    return 0;
  });

  return (
    <AnimatePresence>
      {isOpen && (
        <>
          {/* Backdrop */}
          <motion.div
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            onClick={onClose}
            className="fixed inset-0 bg-black/40 dark:bg-black/60 backdrop-blur-sm z-40"
          />

          {/* Modal */}
          <motion.div
            initial={{ opacity: 0, scale: 0.95, y: 20 }}
            animate={{ opacity: 1, scale: 1, y: 0 }}
            exit={{ opacity: 0, scale: 0.95, y: 20 }}
            transition={{ duration: 0.3, ease: [0.22, 1, 0.36, 1] }}
            className="fixed inset-0 flex items-center justify-center z-50 px-4 py-4 md:py-0"
          >
            <div className="w-full max-w-3xl max-h-[90vh] md:max-h-[85vh] !bg-white dark:bg-[#1f2f2b] rounded-[1.75rem] shadow-2xl overflow-hidden flex flex-col">
              {/* Header */}
              <div className="relative py-6 px-6 md:px-8 bg-gradient-to-r from-[var(--alpine-mist)] to-white dark:from-[var(--charcoal-moss)] dark:to-[var(--deep-forest)]">
                <div className="flex items-center justify-between gap-4">
                  <div className="flex items-center gap-3">
                    <Globe size={24} className="text-[var(--muted-gold)]" />
                    <div>
                      <h2
                        className="text-xl md:text-2xl font-bold text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]"
                        style={{ fontFamily: "var(--font-serif)" }}
                      >
                        Select Location & Currency
                      </h2>
                      <p className="text-xs md:text-sm text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] opacity-70 mt-1">
                        Choose your country and preferred currency
                      </p>
                    </div>
                  </div>
                  <button
                    onClick={onClose}
                    className="p-2 hover:bg-[var(--deep-forest)]/10 dark:hover:bg-[var(--alpine-mist)]/10 rounded-lg transition-colors cursor-pointer"
                  >
                    <X
                      size={20}
                      className="text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]"
                    />
                  </button>
                </div>
              </div>

              {/* Content */}
              <div className="flex-1 overflow-y-auto p-6 md:p-8 space-y-6 bg-gradient-to-br from-white to-[#f5f5f0] dark:from-[#1f2f2b] dark:to-[#0d1410]">
                <div className="grid grid-cols-1 md:grid-cols-2 gap-6 md:gap-8">
                  {/* Country Selection */}
                  <div className="space-y-4">
                    <label className="text-sm font-semibold text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] uppercase tracking-wider">
                      Country
                    </label>

                    {/* Search Input */}
                    <div className="relative">
                      <Search
                        size={18}
                        className="absolute left-3 top-3 text-[var(--muted-gold)] opacity-60"
                      />
                      <input
                        ref={countryInputRef}
                        type="text"
                        placeholder="Search countries..."
                        value={countrySearch}
                        onChange={(e) => setCountrySearch(e.target.value)}
                        className="w-full pl-10 pr-4 py-3 rounded-lg border border-[var(--soft-stone)] dark:border-[#3a3f3b] bg-white dark:bg-[#262a26] text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] placeholder:text-[var(--deep-forest)]/40 dark:placeholder:text-[var(--alpine-mist)]/40 focus:outline-none focus:border-[var(--muted-gold)] focus:ring-2 focus:ring-[var(--muted-gold)]/20 transition-all duration-300"
                      />
                    </div>

                    {/* Country List */}
                    <div className="space-y-2 h-48 md:h-64 overflow-y-auto pr-2 border border-[var(--soft-stone)] dark:border-[var(--charcoal-moss)] rounded-lg p-2 bg-white dark:bg-[#1a1e1a] scrollbar-thin scrollbar-thumb-[var(--muted-gold)] scrollbar-track-white dark:scrollbar-track-[var(--charcoal-moss)]">
                      {filteredCountries.length > 0 ? (
                        filteredCountries.map((item) => (
                          <motion.button
                            key={item.country}
                            whileHover={{ x: 4 }}
                            onClick={() => handleCountryChange(item.country)}
                            className={`w-full text-left px-4 py-2.5 rounded-lg transition-all duration-300 flex items-center justify-between cursor-pointer ${
                              tempCountry === item.country
                                ? "bg-[var(--muted-gold)] text-white dark:text-[#1f2f2b] font-semibold shadow-md"
                                : "bg-white dark:bg-[#262a26] text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] hover:bg-[var(--warm-sand)] dark:hover:bg-[#2f3429] border border-[var(--soft-stone)] dark:border-[#3a3f3b]"
                            }`}
                          >
                            <span>{item.country}</span>
                            <span className="text-xs opacity-70">
                              {item.code}
                            </span>
                          </motion.button>
                        ))
                      ) : (
                        <div className="flex items-center justify-center h-full text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] opacity-50">
                          No countries found
                        </div>
                      )}
                    </div>
                  </div>

                  {/* Currency Selection */}
                  <div className="space-y-4">
                    <label className="text-sm font-semibold text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] uppercase tracking-wider">
                      Currency
                    </label>

                    {/* Search Input */}
                    <div className="relative">
                      <Search
                        size={18}
                        className="absolute left-3 top-3 text-[var(--muted-gold)] opacity-60"
                      />
                      <input
                        ref={currencyInputRef}
                        type="text"
                        placeholder="Search currencies..."
                        value={currencySearch}
                        onChange={(e) => setCurrencySearch(e.target.value)}
                        className="w-full pl-10 pr-4 py-3 rounded-lg border border-[var(--soft-stone)] dark:border-[#3a3f3b] bg-white dark:bg-[#262a26] text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] placeholder:text-[var(--deep-forest)]/40 dark:placeholder:text-[var(--alpine-mist)]/40 focus:outline-none focus:border-[var(--muted-gold)] focus:ring-2 focus:ring-[var(--muted-gold)]/20 transition-all duration-300"
                      />
                    </div>

                    {/* Currency List */}
                    <div className="space-y-2 h-48 md:h-64 overflow-y-auto pr-2 border border-[var(--soft-stone)] dark:border-[var(--charcoal-moss)] rounded-lg p-2 bg-white dark:bg-[#1a1e1a] scrollbar-thin scrollbar-thumb-[var(--muted-gold)] scrollbar-track-white dark:scrollbar-track-[var(--charcoal-moss)]">
                      {filteredCurrencies.length > 0 ? (
                        filteredCurrencies.map((item) => (
                          <motion.button
                            key={item.currency}
                            whileHover={{ x: 4 }}
                            onClick={() => handleCurrencyChange(item.currency)}
                            className={`w-full text-left px-4 py-2.5 rounded-lg transition-all duration-300 flex items-center justify-between cursor-pointer ${
                              tempCurrency === item.currency
                                ? "bg-[var(--muted-gold)] text-white dark:text-[#1f2f2b] font-semibold shadow-md"
                                : "bg-white dark:bg-[#262a26] text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] hover:bg-[var(--warm-sand)] dark:hover:bg-[#2f3429] border border-[var(--soft-stone)] dark:border-[#3a3f3b]"
                            }`}
                          >
                            <span>
                              {item.currency} {item.symbol}
                            </span>
                          </motion.button>
                        ))
                      ) : (
                        <div className="flex items-center justify-center h-full text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] opacity-50">
                          No currencies found
                        </div>
                      )}
                    </div>
                  </div>
                </div>
              </div>

              {/* Footer */}
              <div className="border-t border-[var(--soft-stone)] dark:border-[var(--charcoal-moss)] bg-gradient-to-r from-white to-stone-50 dark:from-[#1f2f2b] dark:to-[#262a26] px-6 md:px-8 py-4 flex gap-3 justify-end">
                <motion.button
                  whileHover={{ scale: 1.02 }}
                  whileTap={{ scale: 0.98 }}
                  onClick={onClose}
                  className="px-6 py-2.5 rounded-lg border border-[var(--soft-stone)] dark:border-[var(--charcoal-moss)] text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] hover:bg-white/50 dark:hover:bg-[var(--deep-forest)]/30 transition-colors cursor-pointer"
                >
                  Cancel
                </motion.button>
                <motion.button
                  whileHover={{ scale: 1.02 }}
                  whileTap={{ scale: 0.98 }}
                  onClick={handleApply}
                  className="px-6 py-2.5 rounded-lg bg-[var(--muted-gold)] text-[var(--deep-forest)] font-semibold hover:shadow-lg transition-all cursor-pointer"
                >
                  Apply Settings
                </motion.button>
              </div>
            </div>
          </motion.div>
        </>
      )}
    </AnimatePresence>
  );
}
