import { motion, AnimatePresence } from "motion/react";
import { X } from "lucide-react";

export function RulesModal({ isOpen, onClose, rules }) {
  if (!rules || !Array.isArray(rules) || rules.length === 0) return null;

  return (
    <AnimatePresence>
      {isOpen && (
        <motion.div
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
          onClick={onClose}
          className="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4"
        >
          <motion.div
            initial={{ scale: 0.95, opacity: 0 }}
            animate={{ scale: 1, opacity: 1 }}
            exit={{ scale: 0.95, opacity: 0 }}
            onClick={(e) => e.stopPropagation()}
            className="bg-background rounded-3xl w-full max-w-2xl max-h-[85vh] overflow-y-auto shadow-2xl border border-border"
          >
            {/* Header */}
            <div className="sticky top-0 bg-background border-b border-border p-6 flex justify-between items-center z-10">
              <h2 className="text-2xl font-serif text-foreground">
                All House Rules
              </h2>
              <button
                onClick={onClose}
                className="p-2 hover:bg-secondary rounded-lg transition-colors cursor-pointer"
              >
                <X className="w-6 h-6 text-foreground" />
              </button>
            </div>

            {/* Content */}
            <div className="p-6 space-y-4">
              {rules.map((rule, idx) => (
                <motion.div
                  key={idx}
                  initial={{ opacity: 0, x: -20 }}
                  animate={{ opacity: 1, x: 0 }}
                  transition={{ delay: idx * 0.05 }}
                  className="p-4 bg-secondary rounded-xl border-l-4 border-l-accent hover:shadow-md transition-shadow"
                >
                  <div className="flex items-start gap-4">
                    <span className="flex-shrink-0 w-8 h-8 flex items-center justify-center bg-accent text-accent-foreground rounded-full text-sm font-bold">
                      {idx + 1}
                    </span>
                    <p className="text-foreground/90 leading-relaxed flex-1">
                      {rule}
                    </p>
                  </div>
                </motion.div>
              ))}
            </div>

            {/* Footer */}
            <div className="sticky bottom-0 bg-background/95 border-t border-border px-6 md:px-8 py-4 flex justify-end">
              <button
                onClick={onClose}
                className="px-6 py-2 bg-accent text-accent-foreground rounded-lg hover:opacity-90 transition-opacity font-medium"
              >
                Close
              </button>
            </div>
          </motion.div>
        </motion.div>
      )}
    </AnimatePresence>
  );
}
