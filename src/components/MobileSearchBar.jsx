import { useState, useEffect } from "react";
import { MapPin, X, Search } from "lucide-react";
import LocationSearchModal from "./modals/LocationSearchModal";
import CalendarModal from "./modals/CalendarModal";
import GuestsModal from "./modals/GuestsModal";

export function MobileSearchBar({ onSearch }) {
  const [isExpanded, setIsExpanded] = useState(false);
  const [selectedLocation, setSelectedLocation] = useState(null);
  const [selectedDates, setSelectedDates] = useState(null);
  const [selectedGuests, setSelectedGuests] = useState(null);

  const [showLocationModal, setShowLocationModal] = useState(false);
  const [showCalendarModal, setShowCalendarModal] = useState(false);
  const [showGuestsModal, setShowGuestsModal] = useState(false);

  // Load from localStorage on mount
  useEffect(() => {
    const location = JSON.parse(localStorage.getItem("selectedLocation"));
    const dates = JSON.parse(localStorage.getItem("selectedDates"));
    const guests = JSON.parse(localStorage.getItem("selectedGuests"));

    if (location) setSelectedLocation(location);
    if (dates) setSelectedDates(dates);
    if (guests) setSelectedGuests(guests);
  }, []);

  const handleLocationSelect = (location) => {
    setSelectedLocation(location);
    setShowLocationModal(false);
    localStorage.setItem("selectedLocation", JSON.stringify(location));
  };

  const handleDateSelect = (dates) => {
    setSelectedDates(dates);
    setShowCalendarModal(false);
    localStorage.setItem("selectedDates", JSON.stringify(dates));
  };

  const handleGuestsSelect = (guests) => {
    setSelectedGuests(guests);
    setShowGuestsModal(false);
    localStorage.setItem("selectedGuests", JSON.stringify(guests));
  };

  const formatDateRange = () => {
    if (!selectedDates?.start && !selectedDates?.end) return "Dates";
    if (selectedDates?.start && !selectedDates?.end) {
      return new Date(selectedDates.start).toLocaleDateString("en-US", {
        month: "short",
        day: "numeric",
      });
    }
    return "Dates set";
  };

  const formatGuests = () => {
    if (!selectedGuests) return "Guests";
    const { adults = 0, children = 0, pets = 0 } = selectedGuests;
    return `${adults + children}${pets > 0 ? "+" : ""}`;
  };

  return (
    <>
      {/* Mobile Bottom Bar (Hidden on desktop) */}
      <div className="md:hidden fixed bottom-0 left-0 right-0 border-t z-40" style={{ backgroundColor: "var(--alpine-mist)", borderColor: "var(--soft-stone)" }}>
        {!isExpanded ? (
          <button
            onClick={() => setIsExpanded(true)}
            className="w-full px-4 py-4 flex items-center justify-between transition-colors"
            style={{ color: "var(--deep-forest)" }}
            onMouseEnter={(e) => { e.currentTarget.style.backgroundColor = "var(--warm-sand)"; }}
            onMouseLeave={(e) => { e.currentTarget.style.backgroundColor = "transparent"; }}
          >
            <div className="flex items-center gap-2">
              <MapPin className="w-5 h-5" style={{ color: "var(--muted-gold)" }} />
              <span className="text-sm font-medium">
                {selectedLocation?.location_name || "Select location"}
              </span>
            </div>
            <div className="flex items-center gap-3 text-xs" style={{ color: "var(--soft-stone)" }}>
              <span className="px-2 py-1 rounded-full" style={{ backgroundColor: "var(--warm-sand)", color: "var(--deep-forest)" }}>{formatDateRange()}</span>
              <span className="px-2 py-1 rounded-full" style={{ backgroundColor: "var(--warm-sand)", color: "var(--deep-forest)" }}>{formatGuests()}</span>
            </div>
          </button>
        ) : (
          <div className="p-4 space-y-4 pb-24" style={{ backgroundColor: "var(--alpine-mist)" }}>
            {/* Close button */}
            <div className="flex items-center justify-between mb-4">
              <h3 className="text-lg font-semibold" style={{ color: "var(--deep-forest)" }}>Search</h3>
              <button
                onClick={() => setIsExpanded(false)}
                className="p-2 rounded-full transition-colors"
                style={{ color: "var(--deep-forest)" }}
                onMouseEnter={(e) => { e.currentTarget.style.backgroundColor = "var(--soft-stone)"; }}
                onMouseLeave={(e) => { e.currentTarget.style.backgroundColor = "transparent"; }}
              >
                <X className="w-6 h-6" />
              </button>
            </div>

            {/* Location */}
            <button
              onClick={() => setShowLocationModal(true)}
              className="w-full text-left p-4 rounded-2xl transition-colors border"
              style={{ backgroundColor: "var(--warm-sand)", borderColor: "var(--soft-stone)" }}
              onMouseEnter={(e) => { e.currentTarget.style.backgroundColor = "var(--soft-stone)"; }}
              onMouseLeave={(e) => { e.currentTarget.style.backgroundColor = "var(--warm-sand)"; }}
            >
              <p className="text-xs font-semibold uppercase mb-2" style={{ color: "var(--soft-stone)" }}>Location</p>
              <p className="font-semibold" style={{ color: "var(--deep-forest)" }}>
                {selectedLocation?.location_name || "Where to?"}
              </p>
            </button>

            {/* Dates */}
            <button
              onClick={() => setShowCalendarModal(true)}
              className="w-full text-left p-4 rounded-2xl transition-colors border"
              style={{ backgroundColor: "var(--warm-sand)", borderColor: "var(--soft-stone)" }}
              onMouseEnter={(e) => { e.currentTarget.style.backgroundColor = "var(--soft-stone)"; }}
              onMouseLeave={(e) => { e.currentTarget.style.backgroundColor = "var(--warm-sand)"; }}
            >
              <p className="text-xs font-semibold uppercase mb-2" style={{ color: "var(--soft-stone)" }}>Check-in & Check-out</p>
              <p className="font-semibold" style={{ color: "var(--deep-forest)" }}>
                {selectedDates?.start && selectedDates?.end
                  ? `${new Date(selectedDates.start).toLocaleDateString(
                      "en-US",
                      { month: "short", day: "numeric" },
                    )} - ${new Date(selectedDates.end).toLocaleDateString(
                      "en-US",
                      { month: "short", day: "numeric" },
                    )}`
                  : "Add dates"}
              </p>
            </button>

            {/* Guests */}
            <button
              onClick={() => setShowGuestsModal(true)}
              className="w-full text-left p-4 rounded-2xl transition-colors border"
              style={{ backgroundColor: "var(--warm-sand)", borderColor: "var(--soft-stone)" }}
              onMouseEnter={(e) => { e.currentTarget.style.backgroundColor = "var(--soft-stone)"; }}
              onMouseLeave={(e) => { e.currentTarget.style.backgroundColor = "var(--warm-sand)"; }}
            >
              <p className="text-xs font-semibold uppercase mb-2" style={{ color: "var(--soft-stone)" }}>Guests & Pets</p>
              <p className="font-semibold" style={{ color: "var(--deep-forest)" }}>
                {selectedGuests
                  ? `${selectedGuests.adults + selectedGuests.children} guests${
                      selectedGuests.pets > 0
                        ? `, ${selectedGuests.pets} pets`
                        : ""
                    }`
                  : "Add guests"}
              </p>
            </button>

            {/* Search Button */}
            <button
              onClick={() => {
                setIsExpanded(false);
                if (onSearch) onSearch();
              }}
              className="w-full px-6 py-3 rounded-2xl font-semibold transition-all duration-300 shadow-md flex items-center justify-center gap-2"
              style={{ backgroundColor: "var(--muted-gold)", color: "var(--deep-forest)" }}
              onMouseEnter={(e) => { e.currentTarget.style.opacity = 0.9; }}
              onMouseLeave={(e) => { e.currentTarget.style.opacity = 1; }}
            >
              <Search className="w-5 h-5" />
              Search
            </button>
          </div>
        )}
      </div>

      {/* Modals */}
      {showLocationModal && (
        <LocationSearchModal
          isOpen={showLocationModal}
          onSelectLocation={handleLocationSelect}
          onClose={() => setShowLocationModal(false)}
        />
      )}

      {showCalendarModal && (
        <CalendarModal
          selectedDates={selectedDates}
          onDateSelect={handleDateSelect}
          onClose={() => setShowCalendarModal(false)}
          isOpen={showCalendarModal}
        />
      )}

      {showGuestsModal && (
        <GuestsModal
          isOpen={showGuestsModal}
          onSelectGuests={handleGuestsSelect}
          onClose={() => setShowGuestsModal(false)}
        />
      )}
    </>
  );
}
