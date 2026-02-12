import { useState, useEffect } from "react";
import { motion, AnimatePresence } from "framer-motion";
import { Users, Plus, Minus, X } from "lucide-react";

export default function GuestsModal({ isOpen, onClose, onSelectGuests }) {
  const [adults, setAdults] = useState(1);
  const [children, setChildren] = useState(0);
  const [pets, setPets] = useState(0);

  // Load from localStorage on mount
  useEffect(() => {
    if (isOpen) {
      const stored = localStorage.getItem("selectedGuests");
      if (stored) {
        try {
          const data = JSON.parse(stored);
          setAdults(data.adults || 1);
          setChildren(data.children || 0);
          setPets(data.pets || 0);
        } catch (error) {
          console.error("Error loading guests:", error);
        }
      }
    }
  }, [isOpen]);

  const handleConfirm = () => {
    const guestData = { adults, children, pets };
    localStorage.setItem("selectedGuests", JSON.stringify(guestData));
    if (onSelectGuests) {
      onSelectGuests(guestData);
    }
    onClose();
  };

  const Counter = ({
    label,
    count,
    onIncrement,
    onDecrement,
    maxCount = 10,
    icon: Icon,
  }) => (
    <div className="flex items-center justify-between p-5 border-b border-[var(--soft-stone)] dark:border-[var(--charcoal-moss)] last:border-b-0">
      <div className="flex items-center gap-3">
        <div className="p-2 bg-[var(--muted-gold)]/20 dark:bg-[var(--muted-gold)]/10 rounded-full">
          <Icon className="w-4 h-4 text-[var(--muted-gold)]" />
        </div>
        <span className="font-medium text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]">
          {label}
        </span>
      </div>
      <div className="flex items-center gap-4">
        <button
          onClick={onDecrement}
          disabled={count === 0}
          className="p-2 rounded-lg bg-[var(--warm-sand)]/50 dark:bg-[#262a26] hover:bg-[var(--warm-sand)] dark:hover:bg-[#2f3429] disabled:opacity-40 disabled:cursor-not-allowed transition-colors cursor-pointer"
        >
          <Minus className="w-4 h-4 text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]" />
        </button>
        <span className="w-8 text-center font-bold text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]">
          {count}
        </span>
        <button
          onClick={onIncrement}
          disabled={count === maxCount}
          className="p-2 rounded-lg bg-[var(--warm-sand)]/50 dark:bg-[#262a26] hover:bg-[var(--warm-sand)] dark:hover:bg-[#2f3429] disabled:opacity-40 disabled:cursor-not-allowed transition-colors cursor-pointer"
        >
          <Plus className="w-4 h-4 text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]" />
        </button>
      </div>
    </div>
  );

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
            <div className="w-full max-w-md pointer-events-auto">
              {/* Modal Container */}
              <div className="bg-white dark:bg-[#1f2f2b] rounded-2xl shadow-2xl overflow-hidden border border-[var(--soft-stone)] dark:border-[var(--charcoal-moss)]">
                {/* Header */}
                <div className="flex items-center justify-between p-6 md:p-8 border-b border-[var(--soft-stone)] dark:border-[var(--charcoal-moss)] bg-gradient-to-r from-[var(--alpine-mist)] to-white dark:from-[var(--charcoal-moss)] dark:to-[var(--deep-forest)]">
                  <div className="flex items-center gap-3">
                    <div className="p-2 bg-[var(--muted-gold)]/20 dark:bg-[var(--muted-gold)]/10 rounded-full">
                      <Users className="w-5 h-5 text-[var(--muted-gold)]" />
                    </div>
                    <div>
                      <h2
                        className="text-xl md:text-2xl font-bold text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]"
                        style={{ fontFamily: "var(--font-serif)" }}
                      >
                        Who's Coming?
                      </h2>
                      <p className="text-xs md:text-sm text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] opacity-70 mt-1">
                        Add guests and family pets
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

                {/* Counters */}
                <div className="divide-y divide-[var(--soft-stone)] dark:divide-[var(--charcoal-moss)]">
                  <Counter
                    label="Adults (18+)"
                    count={adults}
                    onIncrement={() => setAdults(Math.min(adults + 1, 16))}
                    onDecrement={() => setAdults(Math.max(adults - 1, 1))}
                    maxCount={16}
                    icon={Users}
                  />
                  <Counter
                    label="Children (0-17)"
                    count={children}
                    onIncrement={() => setChildren(Math.min(children + 1, 10))}
                    onDecrement={() => setChildren(Math.max(children - 1, 0))}
                    maxCount={10}
                    icon={Users}
                  />
                  <Counter
                    label="Pets"
                    count={pets}
                    onIncrement={() => setPets(Math.min(pets + 1, 5))}
                    onDecrement={() => setPets(Math.max(pets - 1, 0))}
                    maxCount={5}
                    icon={Users}
                  />
                </div>

                {/* Summary */}
                <div className="p-6 md:p-8 bg-[var(--warm-sand)]/20 dark:bg-[var(--charcoal-moss)]/50 border-t border-[var(--soft-stone)] dark:border-[var(--charcoal-moss)]">
                  <p className="text-sm text-[var(--deep-forest)]/70 dark:text-[var(--alpine-mist)]/70 mb-4">
                    <span className="font-bold text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]">
                      {adults + children}
                    </span>{" "}
                    guest{adults + children !== 1 ? "s" : ""}
                    {pets > 0 && (
                      <>
                        {" "}
                        •{" "}
                        <span className="font-bold text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]">
                          {pets}
                        </span>{" "}
                        pet{pets !== 1 ? "s" : ""}
                      </>
                    )}
                  </p>
                  <motion.button
                    whileHover={{ scale: 1.02 }}
                    whileTap={{ scale: 0.98 }}
                    onClick={handleConfirm}
                    className="w-full py-3 bg-[var(--muted-gold)] text-[var(--deep-forest)] hover:shadow-lg transition-all rounded-lg font-bold cursor-pointer"
                  >
                    Confirm Guests
                  </motion.button>
                </div>
              </div>
            </div>
          </motion.div>
        </>
      )}
    </AnimatePresence>
  );
}
