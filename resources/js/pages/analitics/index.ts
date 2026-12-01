import type { Component } from 'vue';
import {
    CmsReportsLayout,
    OverviewLayout,
    SystemReportsLayout,
    TrackingRecordsLayout,
} from '@/components/cms/analytics';
import AnaliticsPage from './main.vue';

export const analiticsSectionLayouts: Record<string, Component> = {
    overview: OverviewLayout,
    'cms-reports': CmsReportsLayout,
    'system-reports': SystemReportsLayout,
    'tracking-records': TrackingRecordsLayout,
};

export { AnaliticsPage };
export default AnaliticsPage;
