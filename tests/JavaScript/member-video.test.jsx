import { expect, it } from "bun:test";
import { renderToStaticMarkup } from "react-dom/server";

import { PersistentSiteLayoutContext } from "@/components/site/SiteShell";
import MembersShow from "@/pages/Community/MembersShow";

const vimeo = "https://player.vimeo.com/video/123456789";
const youtube = "https://www.youtube-nocookie.com/embed/abcdefghijk";
const vimeoOptions = "byline=0&color=ff2d20&title=0&transparent=1";
const privatePlayer = `${vimeo}?h=abcdef1234&${vimeoOptions}`;

it.each([
    [`${vimeo}?h=abcdef1234`, privatePlayer],
    ["https://vimeo.com/123456789/abcdef1234", privatePlayer],
    [vimeo, `${vimeo}?${vimeoOptions}`],
    ["https://vimeo.com/123456789", `${vimeo}?${vimeoOptions}`],
    ["https://vimeo.com/channels/staffpicks/123456789", `${vimeo}?${vimeoOptions}`],
    ["https://www.youtube.com/watch?v=abcdefghijk", `${youtube}?rel=0&modestbranding=1`],
])("defers the correct member video player for %s", (video, expectedSource) => {
    const html = renderToStaticMarkup(
        <PersistentSiteLayoutContext value>
            <MembersShow community={{ title: "Testlid", video, cases: [], internships: [] }} />
        </PersistentSiteLayoutContext>,
    );
    const iframe = html.match(/<iframe\b[^>]*>/)?.[0];

    expect(iframe).toBeDefined();
    expect(iframe).toContain(" hidden");
    expect(iframe).not.toContain(" src=");
    expect(iframe).toContain(`data-consent-src="${expectedSource.replaceAll("&", "&amp;")}"`);
    expect(html).toContain("data-consent-placeholder");
});
