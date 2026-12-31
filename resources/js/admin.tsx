import '../css/admin.css';
import { definePlugin } from '@imajiner/admin-sdk';
import Stock from './Stock';

definePlugin({ pages: { 'Locations/Stock': Stock } });
