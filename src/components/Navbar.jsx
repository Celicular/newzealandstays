import { useState, useEffect } from "react";
import { useNavigate } from "react-router-dom";
import {
  User,
  Menu,
  X,
  Globe,
  Heart,
  LogOut,
  ChevronDown,
  Calendar,
} from "lucide-react";
import { motion } from "framer-motion";
import CurrencyModal from "./modals/CurrencyModal";
import { SavedPropertiesModal } from "./Wishlist";
import { AuthChoiceModal } from "./modals/AuthChoiceModal";
import BookingsModal from "./Bookings/BookingsModal";
import ProfileModal from "./modals/ProfileModal";
import { useWishlist } from "../context/WishlistContext";
import { useCurrency } from "../context/CurrencyContext";
import { useTheme } from "../context/ThemeContext";
import { useAuth } from "../context/AuthContext";

export default function Navbar({ isTransparent = true }) {
  const navigate = useNavigate();
  const [scrolled, setScrolled] = useState(false);
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const [currencyModalOpen, setCurrencyModalOpen] = useState(false);
  const [savedPropertiesModalOpen, setSavedPropertiesModalOpen] =
    useState(false);
  const [authChoiceModalOpen, setAuthChoiceModalOpen] = useState(false);
  const [bookingsModalOpen, setBookingsModalOpen] = useState(false);
  const [profileModalOpen, setProfileModalOpen] = useState(false);
  const [userDropdownOpen, setUserDropdownOpen] = useState(false);
  const { currency, country } = useCurrency();
  const { isDark, toggleTheme } = useTheme();
  const { getTotalCount } = useWishlist();
  const { isLoggedIn, user, logout } = useAuth();
  const totalSaved = getTotalCount();

  useEffect(() => {
    const handleScroll = () => {
      setScrolled(window.scrollY > 50);
    };

    window.addEventListener("scroll", handleScroll);
    return () => window.removeEventListener("scroll", handleScroll);
  }, []);

  // Handle navigation to testimonials section
  const handleTestimonialsClick = () => {
    navigate("/");
    // Scroll to testimonials section after navigation
    setTimeout(() => {
      const element = document.getElementById("testimonials");
      if (element) {
        element.scrollIntoView({ behavior: "smooth" });
      }
    }, 100);
  };

  // If isTransparent is true, use scrolled state styling; if false, always styled
  const isStyled = !isTransparent || scrolled;

  return (
    <motion.nav
      initial={{ opacity: 0, y: -20 }}
      animate={{ opacity: 1, y: 0 }}
      transition={{ duration: 0.5, ease: "easeOut" }}
      className={`fixed top-0 left-0 right-0 z-50 transition-all duration-500 ${
        isStyled
          ? "bg-[var(--alpine-mist)] dark:bg-[var(--charcoal-moss)] shadow-sm text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]"
          : "bg-transparent text-[var(--alpine-mist)]"
      }`}
    >
      <div
        className={`border-b transition-colors duration-500 ${
          isStyled
            ? "border-[var(--soft-stone)] dark:border-[#3a3f3b]"
            : "border-white/20"
        }`}
      >
        <div className="max-w-[1400px] mx-auto px-6 lg:px-12">
          <div className="flex items-center justify-between h-20">
            {/* Logo */}
            <div className="flex-shrink-0">
              <img
                onClick={() => navigate("/")}
                src="/logo nobg.png"
                alt="New Zealand Stays"
                className={`h-12 object-contain transition-all duration-500 cursor-pointer ${
                  scrolled || !isTransparent
                    ? "brightness-0 invert"
                    : "brightness-200"
                }`}
              />
            </div>

            {/* Desktop Navigation */}
            <div className="hidden lg:flex items-center space-x-10">
              <button
                onClick={() => navigate("/listings")}
                className="text-sm tracking-wider transition-colors duration-300 hover:text-[var(--muted-gold)]"
              >
                Find Rentals
              </button>
              <button
                onClick={() => navigate("/about")}
                className="text-sm tracking-wider transition-colors duration-300 hover:text-[var(--muted-gold)]"
              >
                About Us
              </button>
              <button
                onClick={() => navigate("/host")}
                className="text-sm tracking-wider transition-colors duration-300 hover:text-[var(--muted-gold)]"
              >
                Host with us
              </button>
              <button
                onClick={handleTestimonialsClick}
                className="text-sm tracking-wider transition-colors duration-300 hover:text-[var(--muted-gold)]"
              >
                Testimonials
              </button>
            </div>

            {/* Right Side Actions */}
            <div className="flex items-center space-x-4 lg:space-x-6">
              {/* Support Button */}
              <motion.button
                whileHover={{ scale: 1.05 }}
                whileTap={{ scale: 0.95 }}
                onClick={() => {
                  // Could navigate to support page or open a support modal
                  window.open("mailto:support@newzelandrentals.com", "_blank");
                }}
                className="hidden lg:block px-4 py-2 rounded-lg border border-current/20 hover:border-[var(--muted-gold)] hover:bg-[var(--muted-gold)]/5 dark:hover:bg-[var(--muted-gold)]/10 transition-all duration-300 text-sm font-medium tracking-wider cursor-pointer"
              >
                Support
              </motion.button>

              {/* Currency Selector */}
              <motion.button
                whileHover={{ scale: 1.05 }}
                whileTap={{ scale: 0.95 }}
                onClick={() => setCurrencyModalOpen(true)}
                className="hidden sm:flex items-center gap-2 px-3 py-2 rounded-lg border border-current/20 hover:border-[var(--muted-gold)] hover:bg-[var(--muted-gold)]/5 dark:hover:bg-[var(--muted-gold)]/10 transition-all duration-300 cursor-pointer"
              >
                <Globe size={16} />
                <span className="text-sm font-medium tracking-wider">
                  {currency}
                </span>
              </motion.button>

              {/* Currency Mobile Button */}
              <button
                onClick={() => setCurrencyModalOpen(true)}
                className="sm:hidden p-2 rounded-full transition-colors duration-300 hover:bg-[var(--soft-stone)] dark:hover:bg-[#3a3f3b] cursor-pointer"
                aria-label="Currency settings"
              >
                <Globe size={18} />
              </button>

              {/* Wishlist Button */}
              <motion.button
                whileHover={{ scale: 1.05 }}
                whileTap={{ scale: 0.95 }}
                onClick={() => setSavedPropertiesModalOpen(true)}
                className="relative p-2 rounded-full transition-colors duration-300 hover:bg-[var(--soft-stone)] dark:hover:bg-[#3a3f3b]"
                aria-label="Saved properties"
              >
                <Heart
                  size={18}
                  fill={totalSaved > 0 ? "currentColor" : "none"}
                />
                {totalSaved > 0 && (
                  <motion.span
                    initial={{ scale: 0 }}
                    animate={{ scale: 1 }}
                    className="absolute -top-2 -right-2 bg-red-500 text-white text-xs font-bold rounded-full w-5 h-5 flex items-center justify-center"
                  >
                    {totalSaved > 99 ? "99+" : totalSaved}
                  </motion.span>
                )}
              </motion.button>

              {/* Auth Button */}
              {!isLoggedIn ? (
                // Not logged in: Show User button that opens modal
                <motion.button
                  whileHover={{ scale: 1.05 }}
                  whileTap={{ scale: 0.95 }}
                  onClick={() => setAuthChoiceModalOpen(true)}
                  className="p-2 rounded-full transition-colors duration-300 hover:bg-[var(--soft-stone)] dark:hover:bg-[#3a3f3b]"
                  aria-label="Sign in or create account"
                >
                  <User size={18} />
                </motion.button>
              ) : (
                // Logged in: Show dropdown with logout
                <div className="relative">
                  <motion.button
                    whileHover={{ scale: 1.05 }}
                    whileTap={{ scale: 0.95 }}
                    onClick={() => setUserDropdownOpen(!userDropdownOpen)}
                    className="p-2 rounded-full transition-colors duration-300 hover:bg-[var(--soft-stone)] dark:hover:bg-[#3a3f3b] flex items-center gap-1"
                    aria-label="User menu"
                  >
                    <User size={18} />
                    <ChevronDown size={14} />
                  </motion.button>

                  {/* Dropdown Menu */}
                  {userDropdownOpen && (
                    <motion.div
                      initial={{ opacity: 0, scale: 0.95 }}
                      animate={{ opacity: 1, scale: 1 }}
                      exit={{ opacity: 0, scale: 0.95 }}
                      className="absolute right-0 mt-2 w-48 bg-[var(--alpine-mist)] dark:bg-[var(--charcoal-moss)] border border-[var(--soft-stone)] dark:border-[#3a3f3b] rounded-lg shadow-xl overflow-hidden z-50"
                    >
                      <div className="px-4 py-3 border-b border-[var(--soft-stone)] dark:border-[#3a3f3b]">
                        <p className="text-sm font-medium text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]">
                          {user?.name || "User"}
                        </p>
                        <p className="text-xs text-[var(--charcoal-moss)] dark:text-[var(--soft-stone)]">
                          {user?.email}
                        </p>
                      </div>
                      <motion.button
                        whileHover={{
                          backgroundColor: "rgba(191, 167, 106, 0.1)",
                        }}
                        onClick={() => {
                          setProfileModalOpen(true);
                          setUserDropdownOpen(false);
                        }}
                        className="w-full text-left px-4 py-3 text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] hover:bg-[var(--muted-gold)]/10 flex items-center gap-2 transition-colors text-sm font-medium border-b border-[var(--soft-stone)] dark:border-[#3a3f3b]"
                      >
                        <User size={16} />
                        Profile
                      </motion.button>
                      <motion.button
                        whileHover={{
                          backgroundColor: "rgba(191, 167, 106, 0.1)",
                        }}
                        onClick={() => {
                          setBookingsModalOpen(true);
                          setUserDropdownOpen(false);
                        }}
                        className="w-full text-left px-4 py-3 text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] hover:bg-[var(--muted-gold)]/10 flex items-center gap-2 transition-colors text-sm font-medium border-b border-[var(--soft-stone)] dark:border-[#3a3f3b]"
                      >
                        <Calendar size={16} />
                        My Bookings
                      </motion.button>
                      <motion.button
                        whileHover={{
                          backgroundColor: "rgba(212, 24, 61, 0.1)",
                        }}
                        onClick={async () => {
                          await logout();
                          setUserDropdownOpen(false);
                        }}
                        className="w-full text-left px-4 py-3 text-red-600 hover:bg-red-50 dark:hover:bg-red-950/30 flex items-center gap-2 transition-colors text-sm font-medium"
                      >
                        <LogOut size={16} />
                        Logout
                      </motion.button>
                    </motion.div>
                  )}
                </div>
              )}

              {/* Mobile Menu Button */}
              <button
                onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
                className="lg:hidden p-2"
                aria-label="Toggle menu"
              >
                {mobileMenuOpen ? <X size={24} /> : <Menu size={24} />}
              </button>
            </div>
          </div>
        </div>
      </div>

      {/* Mobile Menu */}
      {mobileMenuOpen && (
        <motion.div
          initial={{ opacity: 0, y: -20 }}
          animate={{ opacity: 1, y: 0 }}
          className="lg:hidden bg-[var(--alpine-mist)] dark:bg-[var(--charcoal-moss)] border-b border-[var(--soft-stone)] dark:border-[#3a3f3b]"
        >
          <div className="px-6 py-8 space-y-6">
            <button 
              onClick={() => {
                navigate("/listings");
                setMobileMenuOpen(false);
              }} 
              className="block text-lg tracking-wider w-full text-left"
            >
              Find Rentals
            </button>
            <button
              onClick={() => {
                navigate("/about");
                setMobileMenuOpen(false);
              }}
              className="block text-lg tracking-wider w-full text-left"
            >
              About Us
            </button>
            <button 
              onClick={() => {
                navigate("/host");
                setMobileMenuOpen(false);
              }}
              className="block text-lg tracking-wider w-full text-left"
            >
              Host with us
            </button>
            <button 
              onClick={() => {
                handleTestimonialsClick();
                setMobileMenuOpen(false);
              }}
              className="block text-lg tracking-wider w-full text-left"
            >
              Testimonials
            </button>
            <button 
              onClick={() => {
                window.open("mailto:support@newzelandrentals.com", "_blank");
                setMobileMenuOpen(false);
              }}
              className="block text-lg tracking-wider w-full text-left"
            >
              Support
            </button>
          </div>
        </motion.div>
      )}

      {/* Currency Modal */}
      <CurrencyModal
        isOpen={currencyModalOpen}
        onClose={() => setCurrencyModalOpen(false)}
      />

      {/* Saved Properties Modal */}
      <SavedPropertiesModal
        isOpen={savedPropertiesModalOpen}
        onClose={() => setSavedPropertiesModalOpen(false)}
      />

      {/* Auth Choice Modal */}
      <AuthChoiceModal
        isOpen={authChoiceModalOpen}
        onClose={() => setAuthChoiceModalOpen(false)}
      />

      {/* Profile Modal */}
      {isLoggedIn && (
        <ProfileModal
          isOpen={profileModalOpen}
          onClose={() => setProfileModalOpen(false)}
        />
      )}

      {/* Bookings Modal */}
      {isLoggedIn && (
        <BookingsModal
          isOpen={bookingsModalOpen}
          onClose={() => setBookingsModalOpen(false)}
        />
      )}
    </motion.nav>
  );
}
