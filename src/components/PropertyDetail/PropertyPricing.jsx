import { motion } from "motion/react";
import { DollarSign, TrendingDown, AlertCircle } from "lucide-react";
import { useCurrency } from "@/context/CurrencyContext";

export function PropertyPricing({
  basePrice,
  currency,
  weeklyDiscount,
  monthlyDiscount,
  selectedDates,
  minimumStay,
}) {
  const { convertPrice, symbol } = useCurrency();

  if (!basePrice) return null;

  const calculateNights = () => {
    if (!selectedDates.start || !selectedDates.end) return 0;
    const start = new Date(selectedDates.start);
    const end = new Date(selectedDates.end);
    return Math.ceil((end - start) / (1000 * 60 * 60 * 24));
  };

  const nights = calculateNights();
  const convertedPrice = convertPrice(basePrice);
  const subtotal = nights > 0 ? convertedPrice * nights : 0;

  let total = subtotal;
  let discountApplied = "";
  let discountAmount = 0;

  if (nights > 0) {
    if (nights >= 30 && monthlyDiscount > 0) {
      discountAmount = (subtotal * monthlyDiscount) / 100;
      total = subtotal - discountAmount;
      discountApplied = `${monthlyDiscount}% monthly discount`;
    } else if (nights >= 7 && weeklyDiscount > 0) {
      discountAmount = (subtotal * weeklyDiscount) / 100;
      total = subtotal - discountAmount;
      discountApplied = `${weeklyDiscount}% weekly discount`;
    }
  }

  return (
    <motion.section
      initial={{ opacity: 0, y: 20 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true }}
      className="py-8 md:py-12 border-t border-border"
    >
      <h2 className="text-3xl md:text-4xl font-serif text-foreground mb-8">
        Pricing
      </h2>

      {/* Base Price */}
      <motion.div
        initial={{ opacity: 0, scale: 0.95 }}
        whileInView={{ opacity: 1, scale: 1 }}
        viewport={{ once: true }}
        className="bg-gradient-to-br from-secondary to-secondary/50 dark:from-secondary/50 dark:to-secondary/30 rounded-2xl p-8 mb-8"
      >
        <div className="flex items-end gap-4 mb-6">
          <div className="flex-1">
            <p className="text-sm text-muted-foreground mb-2">
              Price per night
            </p>
            <p className="text-4xl md:text-5xl font-serif font-bold text-foreground">
              {symbol}
              {Math.round(convertedPrice).toLocaleString()}
            </p>
          </div>
          <DollarSign className="w-8 h-8 text-accent" />
        </div>

        {/* Discounts Info */}
        {(weeklyDiscount > 0 || monthlyDiscount > 0) && (
          <div className="pt-6 border-t border-border space-y-2 text-sm">
            {weeklyDiscount > 0 && (
              <div className="flex items-center gap-2 text-muted-foreground">
                <TrendingDown className="w-4 h-4 text-accent" />
                <span>{weeklyDiscount}% discount for stays of 7+ nights</span>
              </div>
            )}
            {monthlyDiscount > 0 && (
              <div className="flex items-center gap-2 text-muted-foreground">
                <TrendingDown className="w-4 h-4 text-accent" />
                <span>{monthlyDiscount}% discount for stays of 30+ nights</span>
              </div>
            )}
          </div>
        )}
      </motion.div>

      {/* Booking Details */}
      {nights > 0 && (
        <motion.div
          initial={{ opacity: 0, y: 10 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          className="bg-secondary/30 rounded-2xl p-6 space-y-4"
        >
          <div className="flex justify-between items-center pb-4 border-b border-border">
            <span className="text-foreground/80">
              {symbol}
              {Math.round(convertedPrice).toLocaleString()} × {nights} night
              {nights > 1 ? "s" : ""}
            </span>
            <span className="text-foreground font-medium">
              {symbol}
              {Math.round(subtotal).toLocaleString()}
            </span>
          </div>

          {discountApplied && (
            <div className="flex justify-between items-center text-accent pb-4 border-b border-border">
              <span>{discountApplied}</span>
              <span>
                -{symbol}
                {Math.round(discountAmount).toLocaleString()}
              </span>
            </div>
          )}

          <div className="flex justify-between items-center pt-4">
            <span className="text-lg font-serif font-bold text-foreground">
              Total
            </span>
            <span className="text-2xl font-serif font-bold text-foreground">
              {symbol}
              {Math.round(total).toLocaleString()}
            </span>
          </div>
        </motion.div>
      )}

      {/* Minimum Stay Info */}
      {minimumStay > 1 && (
        <motion.div
          initial={{ opacity: 0, y: 10 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          className="mt-6 flex items-start gap-3 p-4 bg-accent/10 rounded-lg border border-accent/20"
        >
          <AlertCircle className="w-5 h-5 text-accent mt-0.5 flex-shrink-0" />
          <p className="text-sm text-foreground/80">
            Minimum stay required:{" "}
            <span className="font-semibold">
              {minimumStay} night{minimumStay > 1 ? "s" : ""}
            </span>
          </p>
        </motion.div>
      )}

      {nights > 0 && nights < minimumStay && (
        <motion.div
          initial={{ opacity: 0, y: 10 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          className="mt-6 flex items-start gap-3 p-4 bg-destructive/10 rounded-lg border border-destructive/20"
        >
          <AlertCircle className="w-5 h-5 text-destructive mt-0.5 flex-shrink-0" />
          <p className="text-sm text-destructive/80">
            Your selected dates ({nights} night{nights > 1 ? "s" : ""}) don't
            meet the minimum stay requirement of {minimumStay} night
            {minimumStay > 1 ? "s" : ""}.
          </p>
        </motion.div>
      )}
    </motion.section>
  );
}
