import { motion } from "framer-motion";
import { Instagram, Facebook, Mail, Linkedin, Twitter } from "lucide-react";
import { useNavigate } from "react-router-dom";

export default function Footer() {
  const navigate = useNavigate();

  const socialLinks = [
    { icon: Facebook, url: "https://facebook.com", label: "Facebook" },
    { icon: Instagram, url: "https://instagram.com", label: "Instagram" },
    { icon: Twitter, url: "https://twitter.com", label: "Twitter" },
    { icon: Linkedin, url: "https://linkedin.com", label: "LinkedIn" },
  ];
  return (
    <footer className="bg-[var(--charcoal-moss)] text-[var(--alpine-mist)] py-20 px-6 lg:px-12">
      <div className="max-w-[1400px] mx-auto">
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          transition={{ duration: 0.6, ease: "easeOut" }}
          className="grid grid-cols-1 md:grid-cols-5 gap-12 mb-16"
        >
          {/* Brand */}
          <div className="md:col-span-1">
            <img
              src="/logo nobg.png"
              alt="New Zealand Stays"
              className="h-12 object-contain mb-4 brightness-0 invert"
            />
            <p className="text-sm opacity-70 leading-relaxed">
              Your trusted partner for exceptional vacation rentals across New Zealand. Discover, book, and experience unforgettable stays.
            </p>
          </div>

          {/* Navigation */}
          <div>
            <h4 className="text-sm font-medium tracking-wider mb-4 opacity-90">
              NAVIGATION
            </h4>
            <ul className="space-y-3 text-sm opacity-70">
              <li>
                <a
                  href="/"
                  className="hover:opacity-100 transition-opacity duration-300"
                >
                  Home
                </a>
              </li>
              <li>
                <a
                  href="/#/listings"
                  className="hover:opacity-100 transition-opacity duration-300"
                >
                  Find Rentals
                </a>
              </li>
              <li>
                <a
                  href="#"
                  className="hover:opacity-100 transition-opacity duration-300"
                >
                  Become a Host
                </a>
              </li>
            </ul>
          </div>

          {/* Company */}
          <div>
            <h4 className="text-sm font-medium tracking-wider mb-4 opacity-90">
              COMPANY
            </h4>
            <ul className="space-y-3 text-sm opacity-70">
              <li>
                <button
                  onClick={() => navigate("/about")}
                  className="bg-transparent border-none cursor-pointer hover:opacity-100 transition-opacity duration-300 text-left w-full"
                >
                  About Us
                </button>
              </li>
              <li>
                <a
                  href="mailto:support@newzealandstays.com"
                  className="hover:opacity-100 transition-opacity duration-300"
                >
                  Support
                </a>
              </li>
            </ul>
          </div>

          {/* Support */}
          <div>
            <h4 className="text-sm font-medium tracking-wider mb-4 opacity-90">
              SUPPORT
            </h4>
            <ul className="space-y-3 text-sm opacity-70">
              <li>
                <a
                  href="#"
                  className="hover:opacity-100 transition-opacity duration-300"
                >
                  Help & Support
                </a>
              </li>
              <li>
                <a
                  href="#"
                  className="hover:opacity-100 transition-opacity duration-300"
                >
                  Contact Us
                </a>
              </li>
              <li>
                <a
                  href="#"
                  className="hover:opacity-100 transition-opacity duration-300"
                >
                  FAQs
                </a>
              </li>
            </ul>
          </div>

          {/* Legal */}
          <div>
            <h4 className="text-sm font-medium tracking-wider mb-4 opacity-90">
              LEGAL
            </h4>
            <ul className="space-y-3 text-sm opacity-70">
              <li>
                <button
                  onClick={() => navigate("/terms")}
                  className="bg-transparent border-none cursor-pointer hover:opacity-100 transition-opacity duration-300 text-left w-full"
                >
                  Terms & Conditions
                </button>
              </li>
              <li>
                <button
                  onClick={() => navigate("/privacy")}
                  className="bg-transparent border-none cursor-pointer hover:opacity-100 transition-opacity duration-300 text-left w-full"
                >
                  Privacy Policy
                </button>
              </li>
            </ul>
          </div>
        </motion.div>

        {/* Bottom */}
        <motion.div
          initial={{ opacity: 0 }}
          whileInView={{ opacity: 1 }}
          viewport={{ once: true }}
          transition={{ duration: 0.6, delay: 0.2, ease: "easeOut" }}
          className="pt-8 border-t border-[#3a3f3b] space-y-6"
        >
          {/* Social Icons */}
          <div>
            <p className="text-sm opacity-70 mb-4">Follow Us</p>
            <div className="flex gap-4">
              {socialLinks.map((social, idx) => (
                <motion.a
                  key={idx}
                  href={social.url}
                  target="_blank"
                  rel="noopener noreferrer"
                  whileHover={{ scale: 1.2 }}
                  whileTap={{ scale: 0.95 }}
                  className="p-2 rounded-lg bg-[#3a3f3b] hover:bg-[var(--muted-gold)] transition-colors duration-300"
                  aria-label={social.label}
                >
                  <social.icon size={20} />
                </motion.a>
              ))}
            </div>
          </div>

          <p className="text-sm opacity-60">© 2026 New Zealand Stays All rights reserved.</p>
          
          {/* Powered By Section */}
          <div className="pt-4">
            <p className="text-sm opacity-70 mb-3">Powered by</p>
            <a
              href="https://www.BookHolidayRental.com"
              target="_blank"
              rel="noopener noreferrer"
              className="inline-block hover:opacity-80 transition-opacity duration-300"
            >
              <img
                src="/bhrlogo.png"
                alt="BookHolidayRental.com"
                className="h-8 object-contain brightness-0 invert"
              />
            </a>
          </div>
        </motion.div>
      </div>
    </footer>
  );
}
