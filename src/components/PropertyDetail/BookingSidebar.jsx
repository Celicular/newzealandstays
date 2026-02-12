import { motion } from "motion/react";
import { ChevronUp, ChevronDown, Star, Heart } from "lucide-react";
import { useCurrency } from "@/context/CurrencyContext";

export function BookingSidebar({
  property,
  selectedDates,
  guestCount,
  onDatesClick,
  onGuestChange,
  onReserveClick,
  onSaveClick,
  isSaved,
}) {
  const { symbol, convertPrice } = useCurrency();

  const nights =
    selectedDates.start && selectedDates.end
      ? Math.ceil(
          (new Date(selectedDates.end) - new Date(selectedDates.start)) /
            (1000 * 60 * 60 * 24),
        )
      : 0;

  const convertedPrice = convertPrice(property.base_price);
  const totalPrice = convertedPrice * nights;

  const canReserve =
    selectedDates.start &&
    selectedDates.end &&
    guestCount > 0 &&
    nights > 0;

  return (
    <motion.div
      initial={{ opacity: 0, x: 20 }}
      animate={{ opacity: 1, x: 0 }}
      className="sticky top-32 bg-card dark:bg-card rounded-3xl shadow-xl dark:shadow-lg border border-border p-8 space-y-6 h-fit"
    >
      {/* Price Display */}
      <div>
        <p className="text-sm text-muted-foreground mb-2">Price per night</p>
        <div className="flex items-baseline gap-2">
          <p className="text-4xl font-serif font-bold text-foreground">
            {symbol}
            {Math.round(convertedPrice).toLocaleString()}
          </p>
          {property.rating && (
            <div className="flex items-center gap-1 ml-auto">
              <Star className="w-5 h-5 fill-accent text-accent" />
              <span className="text-sm font-semibold text-foreground">
                {property.rating.toFixed(1)}
              </span>
            </div>
          )}
        </div>
      </div>

      {/* Date Inputs */}
      <div className="space-y-3">
        <button
          onClick={onDatesClick}
          className="w-full p-4 border border-border dark:border-border rounded-xl text-left hover:border-accent hover:bg-accent/5 transition-colors cursor-pointer"
        >
          <p className="text-xs text-muted-foreground font-medium">Check-in</p>
          <p className="font-semibold text-foreground">
            {selectedDates.start
              ? new Date(selectedDates.start).toLocaleDateString("en-US", {
                  month: "short",
                  day: "numeric",
                  year: "numeric",
                })
              : "Add date"}
          </p>
        </button>

        <button
          onClick={onDatesClick}
          className="w-full p-4 border border-border dark:border-border rounded-xl text-left hover:border-accent hover:bg-accent/5 transition-colors cursor-pointer"
        >
          <p className="text-xs text-muted-foreground font-medium">Check-out</p>
          <p className="font-semibold text-foreground">
            {selectedDates.end
              ? new Date(selectedDates.end).toLocaleDateString("en-US", {
                  month: "short",
                  day: "numeric",
                  year: "numeric",
                })
              : "Add date"}
          </p>
        </button>
      </div>

      {/* Guest Counter */}
      <div>
        <p className="text-sm text-muted-foreground font-medium mb-4">Guests</p>
        <div className="flex items-center justify-between bg-secondary/50 dark:bg-secondary/30 p-4 rounded-xl">
          <span className="font-semibold text-foreground">
            {guestCount} guest{guestCount > 1 ? "s" : ""}
          </span>
          <div className="flex gap-3">
            <button
              onClick={() => onGuestChange("decrease")}
              disabled={guestCount <= 1}
              className="p-2 bg-background hover:bg-background/80 disabled:opacity-50 disabled:cursor-not-allowed rounded-lg transition-colors cursor-pointer"
            >
              <ChevronDown className="w-5 h-5 text-foreground" />
            </button>
            <button
              onClick={() => onGuestChange("increase")}
              disabled={guestCount >= (property.guests_max || 16)}
              className="p-2 bg-background hover:bg-background/80 disabled:opacity-50 disabled:cursor-not-allowed rounded-lg transition-colors cursor-pointer"
            >
              <ChevronUp className="w-5 h-5 text-foreground" />
            </button>
          </div>
        </div>
      </div>

      {/* Pricing Summary */}
      {nights > 0 && (
        <motion.div
          initial={{ opacity: 0, y: 10 }}
          animate={{ opacity: 1, y: 0 }}
          className="space-y-3 py-4 border-y border-border"
        >
          <div className="flex justify-between text-sm text-muted-foreground">
            <span>
              {symbol}
              {Math.round(convertedPrice).toLocaleString()} × {nights} night
              {nights > 1 ? "s" : ""}
            </span>
            <span>
              {symbol}
              {Math.round(convertedPrice * nights).toLocaleString()}
            </span>
          </div>
          {property.weekly_discount > 0 && nights >= 7 && (
            <div className="flex justify-between text-sm text-accent font-medium">
              <span>{property.weekly_discount}% weekly discount</span>
              <span>
                -{symbol}
                {Math.round(
                  (convertedPrice * nights * property.weekly_discount) / 100,
                ).toLocaleString()}
              </span>
            </div>
          )}
          {property.monthly_discount > 0 && nights >= 30 && (
            <div className="flex justify-between text-sm text-accent font-medium">
              <span>{property.monthly_discount}% monthly discount</span>
              <span>
                -{symbol}
                {Math.round(
                  (convertedPrice * nights * property.monthly_discount) / 100,
                ).toLocaleString()}
              </span>
            </div>
          )}
          <div className="flex justify-between text-lg font-serif font-bold text-foreground pt-2">
            <span>Total</span>
            <span>
              {symbol}
              {Math.round(totalPrice).toLocaleString()}
            </span>
          </div>
        </motion.div>
      )}

      {/* Reserve Button */}
      <motion.button
        whileTap={{ scale: 0.98 }}
        onClick={onReserveClick}
        disabled={!canReserve}
        className="w-full bg-accent hover:bg-accent/90 disabled:opacity-50 disabled:cursor-not-allowed text-accent-foreground py-4 rounded-xl font-semibold transition-all shadow-lg hover:shadow-xl cursor-pointer"
      >
        {!canReserve ? "Select dates & guests" : "Reserve"}
      </motion.button>

      {/* Save Button */}
      <motion.button
        whileTap={{ scale: 0.98 }}
        onClick={onSaveClick}
        className="w-full border-2 border-accent/50 hover:border-accent hover:bg-accent/5 text-foreground dark:text-accent py-3 rounded-xl font-semibold transition-all flex items-center justify-center gap-2 cursor-pointer"
      >
        <Heart
          size={18}
          fill={isSaved ? "currentColor" : "none"}
          style={{ color: isSaved ? "#d4183d" : "currentColor" }}
        />
        {isSaved ? "Saved to Wishlist" : "Save for Later"}
      </motion.button>

      {/* Info Text */}
      <p className="text-xs text-center text-muted-foreground">
        You won't be charged yet
      </p>
    </motion.div>
  );
}
