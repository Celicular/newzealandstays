import { useState } from "react";
import { motion, AnimatePresence } from "motion/react";
import { X, ChevronUp, ChevronDown } from "lucide-react";
import { useCurrency } from "@/context/CurrencyContext";
import { useAuth } from "@/context/AuthContext";
import { createBooking } from "@/api/axiosClient";

export function BookingModal({
  isOpen,
  onClose,
  property,
  selectedDates,
  guestCount,
}) {
  const { symbol, convertPrice } = useCurrency();
  const { user } = useAuth();

  // Form state
  const [formData, setFormData] = useState({
    adults: 1,
    children: 0,
    infants: 0,
    pets: 0,
    specialRequests: "",
    paymentMethod: "card",
    agreePolicy: false,
    agreeRules: false,
  });

  // UI state
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState(null);
  const [success, setSuccess] = useState(false);

  if (!isOpen) return null;

  // Calculate nights
  const nights = Math.ceil(
    (new Date(selectedDates.end) - new Date(selectedDates.start)) /
      (1000 * 60 * 60 * 24)
  );

  // Calculate prices
  const basePrice = property.base_price;
  const convertedPrice = convertPrice(basePrice);
  const totalPriceInUSD = basePrice * nights;
  const totalPriceDisplay = convertedPrice * nights;

  // Calculate total guests in form
  const totalGuests = formData.adults + formData.children + formData.infants;

  // Event Handlers
  const handleInputChange = (e) => {
    const { name, value, type, checked } = e.target;
    setFormData((prev) => ({
      ...prev,
      [name]: type === "checkbox" ? checked : value,
    }));
  };

  const handleGuestChange = (type, increment) => {
    const newValue = Math.max(0, formData[type] + (increment ? 1 : -1));
    const currentTotal = formData.adults + formData.children + formData.infants;
    const newTotal = currentTotal - formData[type] + newValue;

    if (newTotal <= property.guests_max) {
      setFormData((prev) => ({
        ...prev,
        [type]: newValue,
      }));
    }
  };

  const validateForm = () => {
    if (totalGuests === 0) {
      setError("Please add at least one guest");
      return false;
    }

    if (!formData.paymentMethod) {
      setError("Please select a payment method");
      return false;
    }

    if (!formData.agreePolicy) {
      setError("Please agree to the cancellation policy");
      return false;
    }

    if (!formData.agreeRules) {
      setError("Please agree to the house rules");
      return false;
    }

    return true;
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError(null);

    if (!validateForm()) {
      return;
    }

    setIsLoading(true);

    try {
      const bookingPayload = {
        property_id: property.id,
        check_in_date: selectedDates.start.toISOString().split("T")[0],
        check_out_date: selectedDates.end.toISOString().split("T")[0],
        total_guests: totalGuests,
        total_price: Math.round(totalPriceInUSD),
        payment_method: formData.paymentMethod,
        guests_composition: {
          adults: formData.adults,
          children: formData.children,
          infants: formData.infants,
          pets: formData.pets,
        },
        special_requests: formData.specialRequests,
      };

      const response = await createBooking(bookingPayload);

      if (response.success) {
        setSuccess(true);
        setTimeout(() => {
          onClose();
          setSuccess(false);
          setFormData({
            adults: 1,
            children: 0,
            infants: 0,
            pets: 0,
            specialRequests: "",
            paymentMethod: "card",
            agreePolicy: false,
            agreeRules: false,
          });
        }, 2000);
      } else {
        setError(response.message || "Booking failed. Please try again.");
        setIsLoading(false);
      }
    } catch (error) {
      console.error("Booking error:", error);
      setError(
        error.message || "Booking failed. Please try again."
      );
      setIsLoading(false);
    }
  };

  return (
    <AnimatePresence>
      <motion.div
        initial={{ opacity: 0 }}
        animate={{ opacity: 1 }}
        exit={{ opacity: 0 }}
        className="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
        onClick={onClose}
      >
        <motion.div
          initial={{ opacity: 0, scale: 0.95 }}
          animate={{ opacity: 1, scale: 1 }}
          exit={{ opacity: 0, scale: 0.95 }}
          className="bg-card dark:bg-card rounded-3xl shadow-2xl w-full max-w-md mx-4 p-8 max-h-[90vh] overflow-y-auto border border-border"
          onClick={(e) => e.stopPropagation()}
        >
          {/* Header */}
          <div className="flex items-center justify-between mb-6">
            <h2 className="text-2xl font-bold text-foreground">
              Complete Your Booking
            </h2>
            <button
              onClick={onClose}
              className="p-2 hover:bg-secondary/50 rounded-lg transition-colors"
            >
              <X className="w-5 h-5 text-foreground" />
            </button>
          </div>

          {/* Error Message */}
          {error && (
            <motion.div
              initial={{ opacity: 0, y: -10 }}
              animate={{ opacity: 1, y: 0 }}
              className="p-4 rounded-xl bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 text-sm mb-4"
            >
              {error}
            </motion.div>
          )}

          {/* Success Message */}
          {success && (
            <motion.div
              initial={{ opacity: 0, y: -10 }}
              animate={{ opacity: 1, y: 0 }}
              className="p-4 rounded-xl bg-green-50 dark:bg-green-950/30 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-400 text-sm mb-4"
            >
              ✓ Booking created successfully!
            </motion.div>
          )}

          {/* Form */}
          <form onSubmit={handleSubmit} className="space-y-6">
            {/* Guests Section */}
            <div className="space-y-4">
              <h3 className="font-bold text-foreground text-lg">
                Guest Breakdown
              </h3>

              {/* Adults */}
              <div className="flex items-center justify-between p-4 bg-secondary/30 rounded-xl border border-border">
                <span className="font-medium text-foreground">Adults</span>
                <div className="flex items-center gap-3">
                  <button
                    type="button"
                    onClick={() => handleGuestChange("adults", false)}
                    disabled={formData.adults <= 0}
                    className="p-2 bg-background hover:bg-secondary/50 disabled:opacity-50 disabled:cursor-not-allowed rounded-lg transition-colors"
                  >
                    <ChevronDown className="w-4 h-4 text-foreground" />
                  </button>
                  <span className="w-8 text-center font-semibold text-foreground">
                    {formData.adults}
                  </span>
                  <button
                    type="button"
                    onClick={() => handleGuestChange("adults", true)}
                    disabled={totalGuests >= property.guests_max}
                    className="p-2 bg-background hover:bg-secondary/50 disabled:opacity-50 disabled:cursor-not-allowed rounded-lg transition-colors"
                  >
                    <ChevronUp className="w-4 h-4 text-foreground" />
                  </button>
                </div>
              </div>

              {/* Children */}
              <div className="flex items-center justify-between p-4 bg-secondary/30 rounded-xl border border-border">
                <span className="font-medium text-foreground">Children</span>
                <div className="flex items-center gap-3">
                  <button
                    type="button"
                    onClick={() => handleGuestChange("children", false)}
                    disabled={formData.children <= 0}
                    className="p-2 bg-background hover:bg-secondary/50 disabled:opacity-50 disabled:cursor-not-allowed rounded-lg transition-colors"
                  >
                    <ChevronDown className="w-4 h-4 text-foreground" />
                  </button>
                  <span className="w-8 text-center font-semibold text-foreground">
                    {formData.children}
                  </span>
                  <button
                    type="button"
                    onClick={() => handleGuestChange("children", true)}
                    disabled={totalGuests >= property.guests_max}
                    className="p-2 bg-background hover:bg-secondary/50 disabled:opacity-50 disabled:cursor-not-allowed rounded-lg transition-colors"
                  >
                    <ChevronUp className="w-4 h-4 text-foreground" />
                  </button>
                </div>
              </div>

              {/* Infants */}
              <div className="flex items-center justify-between p-4 bg-secondary/30 rounded-xl border border-border">
                <span className="font-medium text-foreground">Infants</span>
                <div className="flex items-center gap-3">
                  <button
                    type="button"
                    onClick={() => handleGuestChange("infants", false)}
                    disabled={formData.infants <= 0}
                    className="p-2 bg-background hover:bg-secondary/50 disabled:opacity-50 disabled:cursor-not-allowed rounded-lg transition-colors"
                  >
                    <ChevronDown className="w-4 h-4 text-foreground" />
                  </button>
                  <span className="w-8 text-center font-semibold text-foreground">
                    {formData.infants}
                  </span>
                  <button
                    type="button"
                    onClick={() => handleGuestChange("infants", true)}
                    disabled={totalGuests >= property.guests_max}
                    className="p-2 bg-background hover:bg-secondary/50 disabled:opacity-50 disabled:cursor-not-allowed rounded-lg transition-colors"
                  >
                    <ChevronUp className="w-4 h-4 text-foreground" />
                  </button>
                </div>
              </div>

              {/* Pets */}
              <div className="flex items-center justify-between p-4 bg-secondary/30 rounded-xl border border-border">
                <span className="font-medium text-foreground">Pets</span>
                <div className="flex items-center gap-3">
                  <button
                    type="button"
                    onClick={() => handleGuestChange("pets", false)}
                    disabled={formData.pets <= 0}
                    className="p-2 bg-background hover:bg-secondary/50 disabled:opacity-50 disabled:cursor-not-allowed rounded-lg transition-colors"
                  >
                    <ChevronDown className="w-4 h-4 text-foreground" />
                  </button>
                  <span className="w-8 text-center font-semibold text-foreground">
                    {formData.pets}
                  </span>
                  <button
                    type="button"
                    onClick={() => handleGuestChange("pets", true)}
                    className="p-2 bg-background hover:bg-secondary/50 rounded-lg transition-colors"
                  >
                    <ChevronUp className="w-4 h-4 text-foreground" />
                  </button>
                </div>
              </div>

              <p className="text-xs text-muted-foreground">
                Total: {totalGuests} / {property.guests_max} guests
              </p>
            </div>

            {/* Special Requests */}
            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                Special Requests{" "}
                <span className="text-muted-foreground">(optional)</span>
              </label>
              <textarea
                name="specialRequests"
                value={formData.specialRequests}
                onChange={handleInputChange}
                placeholder="e.g., Late checkout, crib needed, allergies..."
                rows="3"
                className="w-full px-4 py-3 rounded-xl border border-border bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-accent/50 transition-all"
              />
            </div>

            {/* Payment Method */}
            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                Payment Method <span className="text-destructive">*</span>
              </label>
              <select
                name="paymentMethod"
                value={formData.paymentMethod}
                onChange={handleInputChange}
                className="w-full px-4 py-3 rounded-xl border border-border bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-accent/50 transition-all"
              >
                <option value="card">Credit/Debit Card</option>
                <option value="paypal">PayPal</option>
                <option value="bank_transfer">Bank Transfer</option>
              </select>
            </div>

            {/* Price Summary */}
            <div className="bg-secondary/30 p-4 rounded-xl space-y-3 border border-border">
              <div className="flex justify-between text-sm">
                <span className="text-muted-foreground">
                  {symbol}
                  {Math.round(convertedPrice).toLocaleString()} × {nights}{" "}
                  night{nights > 1 ? "s" : ""}
                </span>
                <span className="font-medium text-foreground">
                  {symbol}
                  {Math.round(convertedPrice * nights).toLocaleString()}
                </span>
              </div>

              <div className="border-t border-border pt-3">
                <div className="flex justify-between font-bold text-lg">
                  <span className="text-foreground">Total</span>
                  <span className="text-accent">
                    {symbol}
                    {Math.round(totalPriceDisplay).toLocaleString()}
                  </span>
                </div>
              </div>
            </div>

            {/* Policy Agreements */}
            <div className="space-y-3">
              <label className="flex items-start gap-3 cursor-pointer group">
                <input
                  type="checkbox"
                  name="agreePolicy"
                  checked={formData.agreePolicy}
                  onChange={handleInputChange}
                  className="w-5 h-5 mt-0.5 rounded border-border text-accent focus:ring-accent focus:ring-2 transition-colors"
                />
                <span className="text-sm text-foreground">
                  I agree to the{" "}
                  <a href="#" className="text-accent hover:underline font-medium">
                    cancellation policy
                  </a>
                </span>
              </label>

              <label className="flex items-start gap-3 cursor-pointer group">
                <input
                  type="checkbox"
                  name="agreeRules"
                  checked={formData.agreeRules}
                  onChange={handleInputChange}
                  className="w-5 h-5 mt-0.5 rounded border-border text-accent focus:ring-accent focus:ring-2 transition-colors"
                />
                <span className="text-sm text-foreground">
                  I agree to the{" "}
                  <a href="#" className="text-accent hover:underline font-medium">
                    house rules
                  </a>
                </span>
              </label>
            </div>

            {/* Submit Button */}
            <button
              type="submit"
              disabled={isLoading || success}
              className="w-full py-3 bg-accent text-accent-foreground font-bold rounded-xl hover:opacity-90 disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-200"
            >
              {isLoading
                ? "Processing..."
                : success
                  ? "✓ Confirmed!"
                  : "Confirm Booking"}
            </button>
          </form>
        </motion.div>
      </motion.div>
    </AnimatePresence>
  );
}
