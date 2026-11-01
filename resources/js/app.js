// Alpine.js — untuk form interaktif (konsep kampung, radio mode, dll)
window.Alpine = Alpine;
Alpine.start();

import TomSelect from 'tom-select';
import 'tom-select/dist/css/tom-select.css';

window.TomSelect = TomSelect;

import Alpine from 'alpinejs';
import {
    createIcons,
    // Navigation
    Search, ArrowRight, ArrowUp, ArrowLeft, ArrowDown,
    ChevronDown, ChevronUp, ChevronLeft, ChevronRight, ChevronsUpDown,
    Menu, X, Plus, Trash2, Edit, Download, Upload, Filter, ExternalLink,
    CopyPlus,
    // Hero & section
    Sparkles, Eye, ShieldCheck, PenLine, Send, MessageSquare,
    Check, CheckCircle2, AlertCircle, AlertTriangle, Info, Pencil,
    // Fitur
    MapPin, Clock, MessageCircle, Bug,
    // Form & auth
    Mail, Lock, KeyRound, Phone, User, Users, List,
    // Operator dashboard
    Inbox, FileText, BarChart3, Map, Settings, HelpCircle, Bell,
    Sun, Moon, LogOut, LayoutDashboard, FolderOpen, BookOpen, Book,
    TrendingUp, TrendingDown, ArrowUpDown, Calendar, Target, Tags,
    ArrowDownToLine, BellOff, FileCheck, XCircle, ArrowRightCircle,
    Undo2, Briefcase, Printer, Cpu, Settings2, History, CalendarCog,
    // Utility
    Loader2, MapPinned, Camera, Image, Save,
} from 'lucide';

const icons = {
    Search, ArrowRight, ArrowUp, ArrowLeft, ArrowDown,
    ChevronDown, ChevronUp, ChevronLeft, ChevronRight, ChevronsUpDown,
    Menu, X, Plus, Trash2, Edit, Download, Upload, Filter, ExternalLink,
    CopyPlus,
    Sparkles, Eye, ShieldCheck, PenLine, Send, MessageSquare,
    Check, CheckCircle2, AlertCircle, AlertTriangle, Info, Pencil,
    MapPin, Clock, MessageCircle, Bug,
    Mail, Lock, KeyRound, Phone, User, Users, List,
    Inbox, FileText, BarChart3, Map, Settings, HelpCircle, Bell,
    Sun, Moon, LogOut, LayoutDashboard, FolderOpen, BookOpen, Book,
    TrendingUp, TrendingDown, ArrowUpDown, Calendar, Target, Tags,
    ArrowDownToLine, BellOff, FileCheck, XCircle, ArrowRightCircle,
    Undo2, Briefcase, Printer, Cpu, Settings2, History, CalendarCog,
    Loader2, MapPinned, Camera, Image, Save,
};

// Lucide icons
document.addEventListener('DOMContentLoaded', function() {
    createIcons({ icons });
});