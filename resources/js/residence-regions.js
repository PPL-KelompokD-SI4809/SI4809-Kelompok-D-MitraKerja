import { createRegionPicker } from './region-picker';

document.querySelectorAll('[data-residence-regions]').forEach(fieldset => {
    const pickers = [...fieldset.querySelectorAll('[data-region-picker]')].map((field, index) =>
        createRegionPicker(field, () => pickers[index + 1]?.focusAndOpen()),
    );
    const regionInputs = pickers.map(({ input }) => input);
    const [province, city, district] = regionInputs;
    const postalCode = fieldset.querySelector('[name="residence_details[postal_code]"]');
    const status = fieldset.querySelector('[data-region-status]');
    const requests = new Map();
    let revision = 0;
    const failed = 'Saran wilayah belum tersedia. Domisili tetap bisa diisi manual.';
    const waitingForProvince = 'Pilih provinsi untuk melihat daftar kabupaten/kota.';
    const waitingForCity = 'Pilih kabupaten/kota untuk melihat daftar kecamatan.';

    const normalize = value => value.trim().toLowerCase();
    const findCode = (regions, input) => regions.find(({ name }) => normalize(name) === normalize(input.value))?.code;

    const load = (parent = '') => {
        if (!requests.has(parent)) {
            const base = fieldset.dataset.residenceRegions;
            const url = parent ? `${base}/${encodeURIComponent(parent)}` : base;
            requests.set(parent, fetch(url, { headers: { Accept: 'application/json' } })
                .then(response => {
                    if (!response.ok) throw new Error('Region lookup failed');
                    return response.json();
                })
                .then(({ data }) => data)
                .catch(error => {
                    requests.delete(parent);
                    throw error;
                }));
        }

        return requests.get(parent);
    };

    const refresh = async () => {
        const current = ++revision;
        let pending = pickers[0];

        try {
            if (!requests.has('')) pending.setRegions(null, 'Memuat daftar provinsi…');
            const provinces = await load();
            if (current !== revision) return;
            pickers[0].setRegions(provinces);
            const provinceCode = findCode(provinces, province);
            if (!provinceCode) {
                pickers[1].setRegions(null, waitingForProvince);
                pickers[2].setRegions(null, waitingForCity);
                status.textContent = '';
                return;
            }

            pending = pickers[1];
            if (!requests.has(provinceCode)) pending.setRegions(null, 'Memuat daftar kabupaten/kota…');
            const cities = await load(provinceCode);
            if (current !== revision) return;
            pickers[1].setRegions(cities);
            const cityCode = findCode(cities, city);
            if (!cityCode) {
                pickers[2].setRegions(null, waitingForCity);
                status.textContent = '';
                return;
            }

            pending = pickers[2];
            if (!requests.has(cityCode)) pending.setRegions(null, 'Memuat daftar kecamatan…');
            const districts = await load(cityCode);
            if (current !== revision) return;
            pickers[2].setRegions(districts);
            status.textContent = '';
        } catch {
            if (current === revision) {
                pending.setRegions(null, 'Daftar wilayah tidak dapat dimuat.');
                status.textContent = failed;
            }
        }
    };

    pickers[1].setRegions(null, waitingForProvince);
    pickers[2].setRegions(null, waitingForCity);

    const previousValues = new Map(regionInputs.map(input => [input, normalize(input.value)]));
    regionInputs.forEach((parent, index) => {
        const childPickers = pickers.slice(index + 1);
        const children = [...regionInputs.slice(index + 1), postalCode];
        parent.addEventListener('input', () => {
            childPickers.forEach(picker => picker.setRegions(null));
            if (childPickers.length) refresh();
        });
        parent.addEventListener('change', () => {
            const value = normalize(parent.value);
            const previous = previousValues.get(parent);
            if (previous && previous !== value) {
                children.forEach(input => { input.value = ''; });
                childPickers.forEach(({ input, setRegions }) => {
                    previousValues.set(input, '');
                    setRegions(null);
                });
            }
            previousValues.set(parent, value);
            if (childPickers.length) refresh();
        });
    });

    fieldset.addEventListener('focusin', refresh);
    province.form.addEventListener('reset', () => queueMicrotask(() => {
        regionInputs.forEach(input => previousValues.set(input, normalize(input.value)));
        pickers.forEach(picker => picker.close());
        pickers[1].setRegions(null);
        pickers[2].setRegions(null);
        refresh();
    }));
});
