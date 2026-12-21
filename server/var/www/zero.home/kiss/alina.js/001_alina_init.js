const ALINA = {
    body: document.body,
    Utils: {
        Date: {
            toUnixTimeStampInSeconds: function (d) {
                var v = new Date(d).getTime() / 1000;
                return v;
            },
        },
    },
    applyUI: function () {
        document.querySelectorAll("input.js-datepicker").forEach(input => {
            const alt = input.dataset.altfield && document.getElementById(input.dataset.altfield);
            const value = input.value;
            input.type = "date";
            const date = new Date(Number(value) * 1000);
            if (value && Number.isFinite(date.getTime())) {
                date.setMinutes(date.getMinutes() - date.getTimezoneOffset());
                input.value = date.toISOString().slice(0, 10);
                if (alt) alt.value = value;
            }
            if (alt) {
                input.addEventListener("change", () => {
                    alt.value = input.value ? ALINA.Utils.Date.toUnixTimeStampInSeconds(input.value) : "";
                });
            }
        });

        const regexHashTagList = /(^|\W)#([a-zA-Zа-яА-Я_]+[0-9\w-]*)/gim;
        document.querySelectorAll(".ck-content").forEach(el => {
            const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
            const nodes = [];
            while (walker.nextNode()) {
                const node = walker.currentNode;
                if (node.data.includes("#") && !node.parentElement.closest("a, script, style, textarea")) {
                    nodes.push(node);
                }
            }
            for (const node of nodes) {
                const text = node.data;
                const fragment = document.createDocumentFragment();
                let offset = 0;
                for (const match of text.matchAll(regexHashTagList)) {
                    const link = document.createElement("a");
                    link.href = "/#/?txt=%23" + match[2];
                    link.textContent = "#" + match[2];
                    fragment.append(text.slice(offset, match.index + match[1].length), link);
                    offset = match.index + match[0].length;
                }
                if (offset) {
                    fragment.append(text.slice(offset));
                    node.replaceWith(fragment);
                }
            }
        });
        console.log("ALINA online");
        //////////////////////////////////////////////////
    },
    CurrentUser: {
        id: -1,
        mail: "xxx@xxx.xxx",
        firstname: "Anonym",
        lastname: "Anonym",
        emblem: "/noimage.png",
    },

    getCurrentUser: async function (
        url = "root/status",
        payload = {},
        cookieNameToken = "token",
        cookieNameUid = "uid",
    ) {
        const baseUrl = window.location.origin;
        const fullUrl = new URL(baseUrl + "/" + url.replace(/^\//, ""));

        for (const [key, value] of Object.entries(payload)) {
            fullUrl.searchParams.set(key, value);
        }
        fullUrl.searchParams.set("isAjax", 1);

        const cookies = document.cookie.split("; ");
        const token = cookies
            .find((c) => c.startsWith(`${cookieNameToken}=`))
            ?.split("=")[1];

        if (!token) {
            return ALINA.CurrentUser;
        }

        const uid = cookies
            .find((c) => c.startsWith(`${cookieNameUid}=`))
            ?.split("=")[1];

        if (!uid) {
            return ALINA.CurrentUser;
        }

        const res = await fetch(fullUrl.toString(), {
            method: "GET",
            headers: {
                uid: uid,
                token: token,
                fgp: navigator.userAgent,
            },
        });

        if (!res.ok) throw new Error(`HTTP ${res.status}`);

        const data = await res.json();
        ALINA.CurrentUser = data.CurrentUser;
        return ALINA.CurrentUser;
    },
};

window.ALINA = ALINA;
