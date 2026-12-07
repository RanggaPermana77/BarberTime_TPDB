import React from 'react';
import { ServiceList } from './Home';

export default function Catalogue({ services }) {
    return (
        <section className="page wrap">
            <p className="overline">Menu perawatan</p>

            <h1>
                Layanan untuk
                <br />
                <em>tampil lebih rapi.</em>
            </h1>

            <p className="page-description">
                Pilih perawatan yang kamu perlukan. Harga dan durasinya
                tercantum di setiap layanan.
            </p>

            <ServiceList services={services} />
        </section>
    );
}