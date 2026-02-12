import { useState, useEffect, useRef } from "react";
import { motion, AnimatePresence } from "framer-motion";
import { Search, MapPin, Loader, X } from "lucide-react";
import axios from "axios";

const GEOAPIFY_API_KEY = "068dfbe8b45a4a1a9584374a3db736e2";

export default function LocationSearchModal({
  isOpen,
  onClose,
  onSelectLocation,
}) {
  const [searchInput, setSearchInput] = useState("");
  const [suggestions, setSuggestions] = useState([]);
  const [loading, setLoading] = useState(false);
  const [selectedIndex, setSelectedIndex] = useState(-1);
  const debounceTimer = useRef(null);

  // Fetch suggestions from Geoapify API - New Zealand only
  const fetchSuggestions = async (query) => {
    if (!query.trim()) {
      setSuggestions([]);
      return;
    }

    setLoading(true);
    try {
      const response = await axios.get(
        "https://api.geoapify.com/v1/geocode/autocomplete",
        {
          params: {
            text: query,
            apiKey: GEOAPIFY_API_KEY,
            limit: 8,
            filter: "countrycode:nz",
          },
        },
      );

      const formattedSuggestions =
        response.data.features?.map((feature) => ({
          name:
            feature.properties.city ||
            feature.properties.name ||
            feature.properties.address_line1,
          address_line1: feature.properties.address_line1,
          address_line2: feature.properties.address_line2,
          lat: feature.geometry.coordinates[1],
          lon: feature.geometry.coordinates[0],
        })) || [];
      setSuggestions(formattedSuggestions);
      setSelectedIndex(-1);
    } catch (error) {
      console.error("Error fetching suggestions:", error);
      setSuggestions([]);
    } finally {
      setLoading(false);
    }
  };

  // Handle search input with debouncing
  const handleSearchInput = (e) => {
    const value = e.target.value;
    setSearchInput(value);

    if (debounceTimer.current) {
      clearTimeout(debounceTimer.current);
    }

    debounceTimer.current = setTimeout(() => {
      fetchSuggestions(value);
    }, 1000);
  };

  // Handle selection from dropdown
  const handleSelectLocation = (suggestion) => {
    const locationData = {
      location_name: suggestion.address_line1 || suggestion.name,
      location_lat: suggestion.lat,
      location_long: suggestion.lon,
    };

    localStorage.setItem("selectedLocation", JSON.stringify(locationData));

    if (onSelectLocation) {
      onSelectLocation(locationData);
    }

    setSearchInput("");
    setSuggestions([]);
    onClose();
  };

  // Handle keyboard navigation
  const handleKeyDown = (e) => {
    switch (e.key) {
      case "ArrowDown":
        e.preventDefault();
        setSelectedIndex((prev) =>
          prev < suggestions.length - 1 ? prev + 1 : prev,
        );
        break;
      case "ArrowUp":
        e.preventDefault();
        setSelectedIndex((prev) => (prev > 0 ? prev - 1 : -1));
        break;
      case "Enter":
        e.preventDefault();
        if (selectedIndex >= 0 && suggestions[selectedIndex]) {
          handleSelectLocation(suggestions[selectedIndex]);
        }
        break;
      case "Escape":
        e.preventDefault();
        onClose();
        break;
      default:
        break;
    }
  };

  useEffect(() => {
    return () => {
      if (debounceTimer.current) {
        clearTimeout(debounceTimer.current);
      }
    };
  }, []);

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
            className="fixed inset-0 z-40 bg-black/40 dark:bg-black/60 backdrop-blur-sm"
          />

          {/* Modal */}
          <motion.div
            initial={{ opacity: 0, scale: 0.95, y: 20 }}
            animate={{ opacity: 1, scale: 1, y: 0 }}
            exit={{ opacity: 0, scale: 0.95, y: 20 }}
            transition={{ duration: 0.3, ease: [0.22, 1, 0.36, 1] }}
            className="fixed inset-0 z-50 flex items-start justify-center pt-20 md:pt-32 px-4 pointer-events-none"
          >
            <div className="w-full max-w-2xl pointer-events-auto">
              {/* Modal Container */}
              <div className="bg-white dark:bg-[#1f2f2b] rounded-2xl shadow-2xl overflow-hidden border border-[var(--soft-stone)] dark:border-[var(--charcoal-moss)]">
                {/* Header */}
                <div className="flex items-center justify-between p-6 md:p-8 border-b border-[var(--soft-stone)] dark:border-[var(--charcoal-moss)] bg-gradient-to-r from-[var(--alpine-mist)] to-white dark:from-[var(--charcoal-moss)] dark:to-[var(--deep-forest)]">
                  <div className="flex items-center gap-3">
                    <div className="p-2 bg-[var(--muted-gold)]/20 dark:bg-[var(--muted-gold)]/10 rounded-full">
                      <MapPin className="w-5 h-5 text-[var(--muted-gold)]" />
                    </div>
                    <div>
                      <h2
                        className="text-xl md:text-2xl font-bold text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]"
                        style={{ fontFamily: "var(--font-serif)" }}
                      >
                        Where in New Zealand?
                      </h2>
                      <p className="text-xs md:text-sm text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] opacity-70 mt-1">
                        Search for your destination
                      </p>
                    </div>
                  </div>
                  <button
                    onClick={onClose}
                    className="p-2 hover:bg-[var(--deep-forest)]/10 dark:hover:bg-[var(--alpine-mist)]/10 rounded-lg transition-colors cursor-pointer"
                    aria-label="Close modal"
                  >
                    <X className="w-5 h-5 text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]" />
                  </button>
                </div>

                {/* Search Input */}
                <div className="p-6 md:p-8 border-b border-[var(--soft-stone)] dark:border-[var(--charcoal-moss)]">
                  <div className="relative">
                    <div className="flex items-center gap-3 bg-white dark:bg-[#262a26] px-4 py-3 rounded-xl border-2 border-[var(--soft-stone)] dark:border-[#3a3f3b] hover:border-[var(--muted-gold)] dark:hover:border-[var(--muted-gold)] transition-all focus-within:border-[var(--muted-gold)]">
                      <Search className="w-5 h-5 text-[var(--muted-gold)] flex-shrink-0" />
                      <input
                        type="text"
                        value={searchInput}
                        onChange={handleSearchInput}
                        onKeyDown={handleKeyDown}
                        placeholder="Search cities, regions, landmarks..."
                        className="bg-transparent border-none outline-none w-full text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] placeholder:text-[var(--deep-forest)]/40 dark:placeholder:text-[var(--alpine-mist)]/40 font-medium"
                        autoFocus
                      />
                      {loading && (
                        <Loader className="w-5 h-5 text-[var(--muted-gold)] animate-spin flex-shrink-0" />
                      )}
                    </div>
                  </div>
                </div>

                {/* Suggestions Dropdown */}
                <div className="max-h-96 overflow-y-auto">
                  {searchInput && suggestions.length > 0 ? (
                    <div className="divide-y divide-[var(--soft-stone)] dark:divide-[var(--charcoal-moss)]">
                      {suggestions.map((suggestion, index) => (
                        <motion.button
                          key={`${suggestion.lat}-${suggestion.lon}`}
                          initial={{ opacity: 0, x: -10 }}
                          animate={{ opacity: 1, x: 0 }}
                          transition={{ delay: index * 0.05 }}
                          onClick={() => handleSelectLocation(suggestion)}
                          onMouseEnter={() => setSelectedIndex(index)}
                          className={`w-full text-left px-6 md:px-8 py-4 md:py-5 transition-all duration-200 flex items-start gap-4 cursor-pointer ${
                            selectedIndex === index
                              ? "bg-[var(--muted-gold)]/20 dark:bg-[var(--muted-gold)]/10 border-l-4 border-[var(--muted-gold)]"
                              : "bg-white dark:bg-[#1f2f2b] hover:bg-[var(--warm-sand)]/30 dark:hover:bg-[#262a26]"
                          }`}
                        >
                          <MapPin className="w-5 h-5 text-[var(--muted-gold)] flex-shrink-0 mt-1" />
                          <div className="flex-1 min-w-0">
                            <p className="text-sm md:text-base font-medium text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] truncate">
                              {suggestion.name}
                            </p>
                            <p className="text-xs md:text-sm text-[var(--deep-forest)]/60 dark:text-[var(--alpine-mist)]/60 mt-1 line-clamp-2">
                              {suggestion.address_line1 ||
                                suggestion.address_line2 ||
                                suggestion.name}
                            </p>
                          </div>
                          <div className="text-xs text-[var(--deep-forest)]/50 dark:text-[var(--alpine-mist)]/50 font-mono flex-shrink-0 whitespace-nowrap">
                            {suggestion.lat.toFixed(2)}°,{" "}
                            {suggestion.lon.toFixed(2)}°
                          </div>
                        </motion.button>
                      ))}
                    </div>
                  ) : searchInput && !loading ? (
                    <div className="p-8 text-center">
                      <MapPin className="w-12 h-12 text-[var(--soft-stone)] dark:text-[var(--charcoal-moss)] mx-auto mb-3 opacity-50" />
                      <p className="text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] font-medium">
                        No locations found
                      </p>
                      <p className="text-xs text-[var(--deep-forest)]/60 dark:text-[var(--alpine-mist)]/60 mt-2">
                        Try a different search term
                      </p>
                    </div>
                  ) : !searchInput ? (
                    <div className="p-8 text-center">
                      <Search className="w-12 h-12 text-[var(--soft-stone)] dark:text-[var(--charcoal-moss)] mx-auto mb-3 opacity-50" />
                      <p className="text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] font-medium">
                        Start typing to search
                      </p>
                      <p className="text-xs text-[var(--deep-forest)]/60 dark:text-[var(--alpine-mist)]/60 mt-2">
                        Search for cities, towns, beaches, landmarks
                      </p>
                    </div>
                  ) : (
                    <div className="p-8 text-center">
                      <Loader className="w-12 h-12 text-[var(--muted-gold)] animate-spin mx-auto mb-3" />
                      <p className="text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] font-medium">
                        Searching New Zealand...
                      </p>
                    </div>
                  )}
                </div>

                {/* Footer Info */}
                {searchInput && suggestions.length > 0 && (
                  <div className="p-4 md:p-6 bg-[var(--warm-sand)]/20 dark:bg-[var(--charcoal-moss)]/50 border-t border-[var(--soft-stone)] dark:border-[var(--charcoal-moss)]">
                    <p className="text-xs text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] opacity-70 text-center">
                      Found {suggestions.length} result
                      {suggestions.length !== 1 ? "s" : ""} • Use arrow keys to
                      navigate
                    </p>
                  </div>
                )}
              </div>
            </div>
          </motion.div>
        </>
      )}
    </AnimatePresence>
  );
}
