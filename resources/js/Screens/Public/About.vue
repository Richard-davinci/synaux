<script setup>
import './public-screen.css';
import B from '../../Components/UI/AppButton.vue';
import T from '../../Components/UI/PageTitle.vue';
import I from '../../Components/UI/AppIcon.vue';
</script>

<template>
    <!-- La presentación explica cómo trabaja synaux con los recursos visuales de la landing. -->
    <section class="page shell public-editorial public-typography" data-public-screen>
        <div class="about-hero">
            <div>
                <T class="public-page-heading"
                   description="Acompañamos a personas y organizaciones que quieren resolver una necesidad digital. En synaux combinamos estrategia, diseño, desarrollo web y marketing para convertir objetivos en un plan de trabajo concreto."
                   eyebrow="Nosotros"
                   title="De la estrategia a la entrega"/>
                <div class="editorial-actions"><B arrow href="/contacto">Hablemos de tu proyecto</B><B href="/portfolio"
                                                                                                       variant="secondary">Ver
                    portfolio</B></div>
            </div>
            <figure class="about-image"><img alt="Planificación de un sitio web con bocetos y una computadora."
                                             src="/images/landing/planificacion.webp">
            </figure>
        </div>
        <!-- Las disciplinas aclaran qué puede resolver synaux antes de presentar el proceso de trabajo. -->
        <section aria-labelledby="about-work-title" class="about-what">
            <h2 id="about-work-title">Qué hacemos</h2>
            <p class="about-section-intro">Cada proyecto tiene un punto de partida distinto. Definimos qué hace falta y
                sumamos las disciplinas necesarias para llegar a una solución clara y útil.</p>
            <div class="about-what-grid">
                <article class="editorial-panel"><h3>Diseño y experiencia</h3>
                    <p>Organizamos contenidos y recorridos para que las personas encuentren lo que necesitan y puedan
                        avanzar con facilidad.</p></article>
                <article class="editorial-panel"><h3>Desarrollo web</h3>
                    <p>Construimos sitios y herramientas web adaptables, alineados con los objetivos y el alcance
                        acordado.</p></article>
                <article class="editorial-panel"><h3>Comunicación digital</h3>
                    <p>Trabajamos en presencia y acciones digitales para que cada proyecto comunique con claridad a su
                        público.</p></article>
            </div>
        </section>
        <div class="about-principles">
            <h2>Cómo trabajamos</h2>
            <p class="about-section-intro">Mantenemos un recorrido claro desde la primera consulta hasta el seguimiento
                del trabajo.</p>
            <div class="principles-grid">
                <article class="editorial-panel"><I class="editorial-icon" name="user"/>
                    <h3>1. Conversamos</h3>
                    <p>Revisamos qué querés resolver, para quién y qué recursos ya tenés.</p></article>
                <article class="editorial-panel"><I class="editorial-icon" name="file"/>
                    <h3>2. Acordamos el alcance</h3>
                    <p>La propuesta detalla entregables, precio, plazos y condiciones para que puedas revisarla antes de
                        decidir.</p></article>
                <article class="editorial-panel"><I class="editorial-icon" name="web"/>
                    <h3>3. Diseñamos y desarrollamos</h3>
                    <p>Avanzamos según lo acordado y compartimos el estado y los próximos pasos del proyecto.</p>
                </article>
                <article class="editorial-panel"><I class="editorial-icon" name="check"/>
                    <h3>4. Revisamos y entregamos</h3>
                    <p>Contrastamos el resultado con el alcance acordado y dejamos las entregas disponibles para su
                        seguimiento.</p>
                </article>
            </div>
        </div>
    </section>
</template>

<style scoped>
/* La fotografía acompaña la presentación y la tarjeta de contacto conserva la acción principal. */
.about-hero {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    align-items: center;
    gap: clamp(24px, 5vw, 56px);
}

.about-image {
    aspect-ratio: 3 / 2;
    margin: 0;
}

.about-principles {
    margin-top: clamp(28px, 5vw, 60px);
}

/* Las disciplinas y el proceso tienen el mismo ritmo visual y se adaptan al ancho disponible. */
.about-what {
    margin-top: clamp(28px, 5vw, 60px);
}

.about-section-intro {
    max-width: 75ch;
    margin: -2px 0 20px;
}

.about-what-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr));
    gap: 18px;
}

.about-what-grid .editorial-panel,
.principles-grid .editorial-panel {
    border-top: 3px solid #2db3a3;
}

.about-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.about-image {
    overflow: hidden;
    border-radius: 16px;
    border: 1px solid #1f6f7f26;
    box-shadow: 0 6px 20px #153b6412;
}

.principles-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 270px), 1fr));
    gap: 20px;
}

@media (max-width: 820px) {
    .about-hero {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
