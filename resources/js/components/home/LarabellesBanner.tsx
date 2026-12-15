import { DlfButtonLink } from "@/components/ui/DlfButton";

export function LarabellesBanner() {
    return (
        <section
            className="dlf-lb-banner dlf-divider-section dlf-divider-theme-inverse"
            aria-labelledby="lb-banner-heading"
        >
            <div className="dlf-lb-banner__inner">
                <div className="dlf-lb-banner__brand">
                    <img
                        className="dlf-lb-banner__logo"
                        src="/assets/img/larabelles-logo.svg"
                        alt="Larabelles"
                        width="174"
                        height="39"
                        loading="lazy"
                        decoding="async"
                    />
                    <p className="dlf-kicker dlf-lb-banner__kicker">
                        Community partner
                    </p>
                </div>
                <p id="lb-banner-heading" className="dlf-lb-banner__text">
                    We stand with Larabelles, the community for PHP &amp;
                    Laravel developers{" "}
                    <span className="dlf-lb-banner__circle">
                        under-represented
                    </span>{" "}
                    due to their{" "}
                    <span className="dlf-lb-banner__accent">gender</span>.
                </p>
                <DlfButtonLink
                    href="/larabelles"
                    face="white"
                    shadow="white"
                    className="dlf-lb-banner__cta"
                >
                    Lees meer
                </DlfButtonLink>
            </div>
        </section>
    );
}
