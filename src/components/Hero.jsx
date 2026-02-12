import { Search, Calendar, Users, MapPin } from "lucide-react";
import { motion } from "framer-motion";
import { useState, useEffect } from "react";
import { useNavigate } from "react-router-dom";
import LocationSearchModal from "./modals/LocationSearchModal";
import CalendarModal from "./modals/CalendarModal";
import GuestsModal from "./modals/GuestsModal";

export default function Hero() {
  const navigate = useNavigate();
  const [isLocationModalOpen, setIsLocationModalOpen] = useState(false);
  const [isCalendarModalOpen, setIsCalendarModalOpen] = useState(false);
  const [isGuestsModalOpen, setIsGuestsModalOpen] = useState(false);

  const [selectedLocation, setSelectedLocation] = useState(null);
  const [selectedDates, setSelectedDates] = useState({
    start: null,
    end: null,
  });
  const [selectedGuests, setSelectedGuests] = useState({
    adults: 1,
    children: 0,
    pets: 0,
  });

  // Load from localStorage on mount
  useEffect(() => {
    const storedLocation = localStorage.getItem("selectedLocation");
    if (storedLocation) {
      try {
        setSelectedLocation(JSON.parse(storedLocation));
      } catch (error) {
        console.error("Error loading location:", error);
      }
    }

    const storedDates = localStorage.getItem("selectedDates");
    if (storedDates) {
      try {
        const dates = JSON.parse(storedDates);
        setSelectedDates({
          start: dates.start ? new Date(dates.start) : null,
          end: dates.end ? new Date(dates.end) : null,
        });
      } catch (error) {
        console.error("Error loading dates:", error);
      }
    }

    const storedGuests = localStorage.getItem("selectedGuests");
    if (storedGuests) {
      try {
        setSelectedGuests(JSON.parse(storedGuests));
      } catch (error) {
        console.error("Error loading guests:", error);
      }
    }
  }, []);

  const formatDateRange = () => {
    if (!selectedDates.start && !selectedDates.end) {
      return "Add dates";
    }
    if (selectedDates.start && !selectedDates.end) {
      return selectedDates.start.toLocaleDateString("en-US", {
        month: "short",
        day: "numeric",
      });
    }
    if (selectedDates.start && selectedDates.end) {
      const start = selectedDates.start.toLocaleDateString("en-US", {
        month: "short",
        day: "numeric",
      });
      const end = selectedDates.end.toLocaleDateString("en-US", {
        month: "short",
        day: "numeric",
      });
      return `${start} - ${end}`;
    }
    return "Add dates";
  };

  const formatGuestCount = () => {
    const total = selectedGuests.adults + selectedGuests.children;
    if (total === 0) return "Add guests";
    const guestText = total === 1 ? "guest" : "guests";
    const petText =
      selectedGuests.pets > 0
        ? `, ${selectedGuests.pets} pet${selectedGuests.pets !== 1 ? "s" : ""}`
        : "";
    return `${total} ${guestText}${petText}`;
  };

  const handleSearch = () => {
    navigate("/listings");
  };

  return (
    <section className="relative h-screen flex items-center justify-center pt-20">
      {/* Background Image */}
      <div className="absolute inset-0 z-0">
        <img
          src="/hero-bg.jpg"
          alt="New Zealand landscape"
          className="w-full h-full object-cover"
        />
        <div className="absolute inset-0 bg-[var(--deep-forest)] dark:bg-[var(--charcoal-moss)] opacity-60 dark:opacity-70"></div>
      </div>

      {/* Content */}
      <motion.div
        initial={{ opacity: 0, y: 30 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ duration: 0.8, delay: 0.3, ease: "easeOut" }}
        className="relative z-10 text-center px-6 max-w-5xl mx-auto"
      >
        <h1
          className="text-5xl md:text-7xl text-[var(--alpine-mist)] mb-6"
          style={{ fontFamily: "var(--font-serif)" }}
        >
          Private Stays Across New Zealand
        </h1>
        <p className="text-lg md:text-xl text-[var(--alpine-mist)] opacity-90 mb-12 max-w-3xl mx-auto leading-relaxed">
          Curated lodges, retreats, and coastal escapes — designed for privacy,
          calm, and refinement.
        </p>

        {/* Search Bar - Glassmorphic */}
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.5, delay: 0.6, ease: "easeOut" }}
          className="backdrop-blur-xl bg-white/10 border border-white/20 rounded-2xl p-4 md:p-8 shadow-2xl max-w-5xl mx-auto"
        >
          <div className="grid grid-cols-1 md:grid-cols-4 gap-4 items-end text-xs md:text-base">
            {/* Destination */}
            <div className="space-y-2">
              <label className="text-xs text-[var(--alpine-mist)]/70 uppercase tracking-wider font-medium">
                Destination
              </label>
              <motion.button
                whileHover={{ scale: 1.02 }}
                onClick={() => setIsLocationModalOpen(true)}
                className="flex items-center gap-3 text-white bg-white/5 backdrop-blur-md px-4 py-3 rounded-xl border border-white/10 hover:border-white/30 hover:bg-white/10 transition-all duration-300 shadow-lg w-full text-left cursor-pointer"
              >
                <MapPin size={18} className="text-[var(--muted-gold)] flex-shrink-0" />
                <span className="font-medium text-white truncate">
                  {selectedLocation
                    ? selectedLocation.location_name.split(",")[0]
                    : "Where to?"}
                </span>
              </motion.button>
            </div>

            {/* Check-in */}
            <div className="space-y-2">
              <label className="text-xs text-[var(--alpine-mist)]/70 uppercase tracking-wider font-medium">
                Check In
              </label>
              <motion.button
                whileHover={{ scale: 1.02 }}
                onClick={() => setIsCalendarModalOpen(true)}
                className="flex items-center gap-3 text-white bg-white/5 backdrop-blur-md px-4 py-3 rounded-xl border border-white/10 hover:border-white/30 hover:bg-white/10 transition-all duration-300 shadow-lg w-full text-left cursor-pointer"
              >
                <Calendar size={18} className="text-[var(--muted-gold)] flex-shrink-0" />
                <span className="font-medium text-white truncate">
                  {formatDateRange()}
                </span>
              </motion.button>
            </div>

            {/* Guests */}
            <div className="space-y-2">
              <label className="text-xs text-[var(--alpine-mist)]/70 uppercase tracking-wider font-medium">
                Guests
              </label>
              <motion.button
                whileHover={{ scale: 1.02 }}
                onClick={() => setIsGuestsModalOpen(true)}
                className="flex items-center gap-3 text-white bg-white/5 backdrop-blur-md px-4 py-3 rounded-xl border border-white/10 hover:border-white/30 hover:bg-white/10 transition-all duration-300 shadow-lg w-full text-left cursor-pointer"
              >
                <Users size={18} className="text-[var(--muted-gold)] flex-shrink-0" />
                <span className="font-medium text-white truncate">
                  {formatGuestCount()}
                </span>
              </motion.button>
            </div>

            {/* Search Button */}
            <motion.button
              whileHover={{ scale: 1.05 }}
              whileTap={{ scale: 0.95 }}
              onClick={handleSearch}
              className="group relative overflow-hidden bg-[var(--muted-gold)] hover:bg-[var(--warm-sand)] text-[var(--deep-forest)] px-6 md:px-8 py-3 md:py-4 rounded-xl transition-all duration-300 shadow-lg hover:shadow-xl font-bold text-sm md:text-base flex items-center justify-center gap-2 cursor-pointer"
            >
              <Search size={18} />
              <span>Search</span>
              <div className="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover:translate-x-full transition-transform duration-700" />
            </motion.button>
          </div>
        </motion.div>

        {/* Info Text */}
        <motion.p
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          transition={{ duration: 0.8, delay: 1.2 }}
          className="text-[var(--alpine-mist)]/70 text-sm mt-6"
        >
          Scroll to explore our featured stays and experiences
        </motion.p>
      </motion.div>

      {/* Modals */}
      <LocationSearchModal
        isOpen={isLocationModalOpen}
        onClose={() => setIsLocationModalOpen(false)}
        onSelectLocation={setSelectedLocation}
      />
      <CalendarModal
        isOpen={isCalendarModalOpen}
        onClose={() => setIsCalendarModalOpen(false)}
        onDateSelect={setSelectedDates}
      />
      <GuestsModal
        isOpen={isGuestsModalOpen}
        onClose={() => setIsGuestsModalOpen(false)}
        onSelectGuests={setSelectedGuests}
      />
    </section>
  );
}
