import { motion, AnimatePresence } from "motion/react";
import { X, CreditCard, RotateCcw, FileText } from "lucide-react";

export function PoliciesModal({ isOpen, onClose, policies, customPolicies }) {
  if (!isOpen) return null;

  const hasPaymentPolicy =
    policies?.payment_policy_custom === 1 && policies?.payment_policy;
  const hasRefundPolicy =
    policies?.refund_policy_custom === 1 && policies?.refund_policy;

  return (
    <AnimatePresence>
      {isOpen && (
        <motion.div
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
          className="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4"
          onClick={onClose}
        >
          <motion.div
            initial={{ scale: 0.95, opacity: 0 }}
            animate={{ scale: 1, opacity: 1 }}
            exit={{ scale: 0.95, opacity: 0 }}
            onClick={(e) => e.stopPropagation()}
            className="bg-background rounded-3xl max-w-2xl w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-border"
          >
            {/* Header */}
            <div className="sticky top-0 bg-background border-b border-border px-6 md:px-8 py-6 flex items-center justify-between">
              <div>
                <h2 className="text-2xl md:text-3xl font-serif text-foreground">
                  All Policies
                </h2>
                <p className="text-sm text-muted-foreground mt-1">
                  Complete policy information for this property
                </p>
              </div>
              <button
                onClick={onClose}
                className="text-muted-foreground hover:text-foreground transition-colors"
              >
                <X className="w-6 h-6" />
              </button>
            </div>

            {/* Content */}
            <div className="p-6 md:p-8 space-y-6">
              {/* Payment Policy */}
              {hasPaymentPolicy && (
                <motion.div
                  initial={{ opacity: 0, y: 10 }}
                  animate={{ opacity: 1, y: 0 }}
                  transition={{ delay: 0.05 }}
                  className="p-6 bg-secondary rounded-xl border border-border"
                >
                  <h3 className="text-lg font-serif text-foreground mb-3 flex items-center gap-2">
                    <CreditCard className="w-5 h-5 text-accent" />
                    Payment Policy
                  </h3>
                  <p className="text-foreground/90 leading-relaxed">
                    {policies.payment_policy}
                  </p>
                </motion.div>
              )}

              {/* Refund Policy */}
              {hasRefundPolicy && (
                <motion.div
                  initial={{ opacity: 0, y: 10 }}
                  animate={{ opacity: 1, y: 0 }}
                  transition={{ delay: 0.1 }}
                  className="p-6 bg-secondary rounded-xl border border-border"
                >
                  <h3 className="text-lg font-serif text-foreground mb-3 flex items-center gap-2">
                    <RotateCcw className="w-5 h-5 text-accent" />
                    Refund Policy
                  </h3>
                  <p className="text-foreground/90 leading-relaxed">
                    {policies.refund_policy}
                  </p>
                </motion.div>
              )}

              {/* Custom Policies */}
              {customPolicies && customPolicies.length > 0 && (
                <>
                  <div className="pt-4 border-t border-border">
                    <h3 className="text-lg font-serif text-foreground mb-4 flex items-center gap-2">
                      <FileText className="w-5 h-5 text-accent" />
                      Additional Policies
                    </h3>
                  </div>

                  <div className="space-y-4">
                    {customPolicies.map((policy, idx) => (
                      <motion.div
                        key={idx}
                        initial={{ opacity: 0, y: 10 }}
                        animate={{ opacity: 1, y: 0 }}
                        transition={{ delay: 0.15 + idx * 0.05 }}
                        className="p-6 bg-secondary rounded-xl border border-border"
                      >
                        <h4 className="text-base font-serif text-foreground mb-3 flex items-center gap-2">
                          <FileText className="w-4 h-4 text-accent" />
                          {policy.title}
                        </h4>
                        <p className="text-foreground/90 leading-relaxed">
                          {policy.description}
                        </p>
                      </motion.div>
                    ))}
                  </div>
                </>
              )}
            </div>

            {/* Footer */}
            <div className="sticky bottom-0 bg-background/95 border-t border-border px-6 md:px-8 py-4 flex justify-end gap-3">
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
