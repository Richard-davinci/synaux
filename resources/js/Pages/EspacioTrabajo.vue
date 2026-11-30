<script setup>
import {computed} from 'vue';
import {Head, usePage} from '@inertiajs/vue3';
import PublicLayout from '../Layouts/PublicLayout.vue';
import ServiceCatalog from '../Screens/Public/ServiceCatalog.vue';
import ServiceDetail from '../Screens/Public/ServiceDetail.vue';
import PortfolioList from '../Screens/Public/PortfolioList.vue';
import PortfolioDetail from '../Screens/Public/PortfolioDetail.vue';
import About from '../Screens/Public/About.vue';
import Contact from '../Screens/Public/Contact.vue';
import Login from '../Screens/Auth/Login.vue';
import Register from '../Screens/Auth/Register.vue';
import ForgotPassword from '../Screens/Auth/ForgotPassword.vue';
import ResetPassword from '../Screens/Auth/ResetPassword.vue';
import EstimatePreview from '../Screens/Estimates/EstimadorPrototipo.vue';
import SavedEstimate from '../Screens/Estimates/EstimacionGuardada.vue';
import ClientOverview from '../Screens/Client/ResumenCliente.vue';
import ClientRequestDetail from '../Screens/Client/DetalleSolicitud.vue';
import RecordList from '../Screens/EspacioTrabajo/ListadoRegistros.vue';
import ClientPublications from '../Screens/Client/Publications.vue';
import Directory from '../Screens/Marketplace/Directory.vue';
import OpportunityList from '../Screens/Marketplace/OpportunityList.vue';
import OpportunityDetail from '../Screens/Marketplace/OpportunityDetail.vue';
import MarketplaceProfileDetail from '../Screens/Marketplace/ProfileDetail.vue';
import Proposals from '../Screens/Marketplace/Proposals.vue';
import Invitations from '../Screens/Marketplace/Invitations.vue';
import ProfessionalOverview from '../Screens/Professional/ResumenProfesional.vue';
import ProfessionalProfileEdit from '../Screens/Professional/ProfileEdit.vue';
import NewRequest from '../Screens/Solicitudes/NuevaSolicitud.vue';
import ManagementOverview from '../Screens/Management/ResumenGestion.vue';
import ManagementRecords from '../Screens/Management/RegistrosGestion.vue';
import AdminTariffs from '../Screens/Admin/Tariffs.vue';
import ReferenciasTarifarias from '../Screens/Admin/ReferenciasTarifarias.vue';
import AdicionalesCompartidos from '../Screens/Admin/AdicionalesCompartidos.vue';
import DirectorioUsuarios from '../Screens/Admin/DirectorioUsuarios.vue';
import FichaUsuario from '../Screens/Admin/FichaUsuario.vue';
import AdminConfigurationPreview from '../Screens/Admin/ConfigurationPreview.vue';
import PortfolioWorkEditor from '../Screens/Portfolio/WorkEditor.vue';
import CatalogList from '../Screens/Admin/CatalogList.vue';
import ServiceEditor from '../Screens/Admin/ServiceEditor.vue';
import BudgetEditor from '../Components/Presupuestos/EditorPresupuesto.vue';
import BudgetDetail from '../Components/Presupuestos/DetallePresupuesto.vue';
import ProjectDetail from '../Components/Projects/ProjectDetail.vue';
import ManagementRequestDetail from '../Components/Management/DetalleSolicitud.vue';
import '../../css/panel.css';
// La selección de pantalla vive en el punto de entrada y respeta el área autorizada por Laravel.
const page = usePage();
const data = computed(() => page.props);
const authScreens = {
    ingreso: Login,
    registro: Register,
    recuperar: ForgotPassword,
    restablecer: ResetPassword,
};
const publicScreens = {
    servicios: ServiceCatalog,
    servicio: ServiceDetail,
    portfolio: PortfolioList,
    trabajo: PortfolioDetail,
    perfil: About,
    contacto: Contact,
    muro: OpportunityList,
    oportunidad: OpportunityDetail,
    profesionales: Directory,
    'perfil-profesional': MarketplaceProfileDetail,
    publicar: NewRequest,
};
const professionalScreens = {
    resumen: ProfessionalOverview,
    perfil: ProfessionalProfileEdit,
    propuestas: Proposals,
    invitaciones: Invitations,
    presupuestos: RecordList,
    proyectos: RecordList,
    portfolio: ManagementRecords,
};
const clientScreens = {
    resumen: ClientOverview,
    publicaciones: ClientPublications,
    propuestas: Proposals,
    invitaciones: Invitations,
    estimaciones: RecordList,
    solicitudes: RecordList,
    presupuestos: RecordList,
    proyectos: RecordList,
};
const component = computed(() => {
    const {screen, area, section, preview} = data.value;
    if (Object.hasOwn(publicScreens, screen)) return publicScreens[screen];
    if (Object.hasOwn(authScreens, screen)) return authScreens[screen];
    if (screen === 'estimador') return EstimatePreview;
    if (screen === 'estimacion') return SavedEstimate;
    if (screen === 'admin') {
        if (section === 'tarifario') return AdminTariffs;
        if (section === 'referencias-tarifarias') return ReferenciasTarifarias;
        if (section === 'adicionales-compartidos') return AdicionalesCompartidos;
        if (section === 'usuarios') return DirectorioUsuarios;
        if (preview && ['preguntas', 'componentes', 'reglas'].includes(section)) return AdminConfigurationPreview;
        const path = page.url.split('?')[0];
        const editingService = /\/servicios\/(nuevo|\d+\/editar)$/.test(path) || Boolean(preview && data.value.catalogServiceId);
        return editingService ? ServiceEditor : CatalogList;
    }
    if (screen === 'editor-presupuesto') return BudgetEditor;
    if (screen === 'editor-trabajo') return PortfolioWorkEditor;
    if (screen === 'solicitud' && area === 'gestion' && data.value.selected?.status !== 'draft') return ManagementRequestDetail;
    if (screen === 'gestion' && section === 'clientes') return data.value.selectedUser ? FichaUsuario : DirectorioUsuarios;
    if (screen === 'gestion') return !section || section === 'resumen' ? ManagementOverview : ManagementRecords;
    if (screen === 'profesional') return professionalScreens[section || 'resumen'] ?? null;
    if (screen === 'solicitud') return ClientRequestDetail;
    if (screen === 'presupuesto') return BudgetDetail;
    if (screen === 'proyecto') return ProjectDetail;
    if (screen === 'cliente') return clientScreens[section || 'resumen'] ?? null;
    return null;
});
</script>
<template>
    <Head :title="data.selected?.title ?? 'synaux'"/>
    <PublicLayout>
        <component :is="component" v-if="component" :key="`${page.url}:${data.referenceKey ?? ''}`" :data="data"/>
        <section v-else class="page shell"/>
    </PublicLayout>
</template>
