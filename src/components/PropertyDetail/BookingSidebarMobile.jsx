import { motion, AnimatePresence } from "motion/react";
import { ChevronUp, ChevronDown } from "lucide-react";
import { useState } from "react";
import { useCurrency } from "@/context/CurrencyContext";

export function BookingSidebarMobile({
  property,
  selectedDates,
  guestCount,
  onDatesClick,
  onGuestChange,
  onReserveClick,
}) {
  const { symbol, convertPrice } = useCurrency();
  const [isExpanded, setIsExpanded] = useState(false);

  const nights =
    selectedDates.start && selectedDates.end
      ? Math.ceil(
          (new Date(selectedDates.end) - new Date(selectedDates.start)) /
            (1000 * 60 * 60 * 24),
        )
      : 0;

  const convertedPrice = convertPrice(property.base_price);
  const totalPrice = convertedPrice * nights;

  return (
    <>
      {/* Sticky Bottom Bar */}
      <motion.div
        initial={{ y: 100 }}
        animate={{ y: 0 }}
        className="fixed bottom-0 left-0 right-0 lg:hidden bg-card dark:bg-card border-t border-border rounded-t-3xl shadow-2xl z-50"
      >
        <motion.button
          onClick={() => setIsExpanded(!isExpanded)}
          className="w-full px-6 py-4 flex items-center justify-between hover:bg-secondary/10 transition-colors cursor-pointer"
        >
          <div className="text-left">
            <p className="text-sm text-muted-foreground">Total</p>
            <p className="text-2xl font-serif font-bold text-foreground">
              {symbol}
              {nights > 0
                ? Math.round(totalPrice).toLocaleString()
                : Math.round(convertedPrice).toLocaleString()}
            </p>
          </div>
          <motion.div
            animate={{ rotate: isExpanded ? 180 : 0 }}
            transition={{ duration: 0.3 }}
          >
            <ChevronUp className="w-6 h-6 text-foreground" />
          </motion.div>
        </motion.button>

        {/* Expanded Content */}
        <AnimatePresence>
          {isExpanded && (
            <motion.div
              initial={{ opacity: 0, height: 0 }}
              animate={{ opacity: 1, height: "auto" }}
              exit={{ opacity: 0, height: 0 }}
              transition={{ duration: 0.3 }}
              className="border-t border-border overflow-hidden"
            >
              <div className="px-6 py-6 space-y-6 max-h-96 overflow-y-auto">
                {/* Date Inputs */}
                <div className="space-y-3">
                  <button
                    onClick={() => {
                      onDatesClick();
                      setIsExpanded(false);
                    }}
                    className="w-full p-4 border border-border rounded-xl text-left hover:border-accent hover:bg-accent/5 transition-colors"
                  >
                    <p className="text-xs text-muted-foreground font-medium">
                      Check-in
                    </p>
                    <p className="font-semibold text-foreground">
                      {selectedDates.start
                        ? new Date(selectedDates.start).toLocaleDateString(
                            "en-US",
                            {
                              month: "short",
                              day: "numeric",
                            },
                          )
                        : "Add date"}
                    </p>
                  </button>

                  <button
                    onClick={() => {
                      onDatesClick();
                      setIsExpanded(false);
                    }}
                    className="w-full p-4 border border-border rounded-xl text-left hover:border-accent hover:bg-accent/5 transition-colors"
                  >
                    <p className="text-xs text-muted-foreground font-medium">
                      Check-out
                    </p>
                    <p className="font-semibold text-foreground">
                      {selectedDates.end
                        ? new Date(selectedDates.end).toLocaleDateString(
                            "en-US",
                            {
                              month: "short",
                              day: "numeric",
                            },
                          )
                        : "Add date"}
                    </p>
                  </button>
                </div>

                {/* Guest Counter */}
                <div>
                  <p className="text-sm text-muted-foreground font-medium mb-3">
                    Guests
                  </p>
                  <div className="flex items-center justify-between bg-secondary/50 p-4 rounded-xl">
                    <span className="font-semibold text-foreground">
                      {guestCount} guest{guestCount > 1 ? "s" : ""}
                    </span>
                    <div className="flex gap-2">
                      <button
                        onClick={() => onGuestChange("decrease")}
                        disabled={guestCount <= 1}
                        className="p-2 bg-background hover:bg-background/80 disabled:opacity-50 rounded-lg cursor-pointer"
                      >
                        <ChevronDown className="w-5 h-5 text-foreground" />
                      </button>
                      <button
                        onClick={() => onGuestChange("increase")}
                        disabled={guestCount >= (property.guests_max || 16)}
                        className="p-2 bg-background hover:bg-background/80 disabled:opacity-50 rounded-lg cursor-pointer"
                      >
                        <ChevronUp className="w-5 h-5 text-foreground" />
                      </button>
                    </div>
                  </div>
                </div>

                {/* Pricing Details */}
                {nights > 0 && (
                  <motion.div
                    initial={{ opacity: 0 }}
                    animate={{ opacity: 1 }}
                    className="space-y-2 py-4 border-y border-border text-sm"
                  >
                    <div className="flex justify-between text-muted-foreground">
                      <span>
                        {symbol}
                        {Math.round(convertedPrice).toLocaleString()} × {nights}{" "}
                        night{nights > 1 ? "s" : ""}
                      </span>
                      <span>
                        {symbol}
                        {Math.round(convertedPrice * nights).toLocaleString()}
                      </span>
                    </div>
                    <div className="flex justify-between font-bold text-foreground pt-3">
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
                  onClick={() => {
                    onReserveClick();
                    setIsExpanded(false);
                  }}
                  className="w-full bg-accent text-accent-foreground py-4 rounded-xl font-semibold transition-all"
                >
                  Reserve
                </motion.button>
              </div>
            </motion.div>
          )}
        </AnimatePresence>
      </motion.div>

      {/* Spacer for mobile */}
      <div className="h-24 lg:hidden" />
    </>
  );
}
